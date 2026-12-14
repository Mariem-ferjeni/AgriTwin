<?php
// Contrôleur des conseils agricoles : CRUD + JOIN (catégorie, auteur) + filtres + règles métier.
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Model/ConseilAgricole.php';
require_once __DIR__ . '/NotificationC.php';

class ConseilAgricoleC
{
    // Listes fermées : servent aux <select> et à la validation PHP (in_array)
    const TYPES_CULTURE = ['Toutes cultures', 'Céréales', 'Arbres fruitiers', 'Maraîchage', 'Fourrages'];
    const SAISONS = ['printemps', 'été', 'automne', 'hiver', "toute l'année"];
    const STATUTS = ['en attente', 'publié', 'refusé'];

    // Partie commune : conseil + catégorie + auteur (2 JOIN)
    const SELECT_COMPLET = 'SELECT c.*, k.nom AS categorie_nom, u.nom AS auteur_nom, u.prenom AS auteur_prenom, u.role AS auteur_role
            FROM conseil_agricole c
            JOIN categorie_conseil k ON k.id_categorie_conseil = c.id_categorie_conseil
            JOIN utilisateur u       ON u.id_utilisateur = c.id_utilisateur';

    // READ : conseils filtrés. $filtres : recherche, categorie, saison, statut, auteur (id_utilisateur), type_culture
    public function listeConseils($filtres = [])
    {
        $db = config::getConnexion();
        $sql = self::SELECT_COMPLET . ' WHERE 1 = 1';
        $params = [];
        if (!empty($filtres['recherche'])) {
            $sql .= ' AND (c.titre LIKE :r1 OR c.contenu LIKE :r2)';
            $params['r1'] = '%' . $filtres['recherche'] . '%';
            $params['r2'] = '%' . $filtres['recherche'] . '%';
        }
        if (!empty($filtres['categorie'])) {
            $sql .= ' AND c.id_categorie_conseil = :cat';
            $params['cat'] = (int) $filtres['categorie'];
        }
        if (in_array($filtres['saison'] ?? '', self::SAISONS, true)) {
            $sql .= ' AND c.saison = :saison';
            $params['saison'] = $filtres['saison'];
        }
        if (in_array($filtres['statut'] ?? '', self::STATUTS, true)) {
            $sql .= ' AND c.statut = :statut';
            $params['statut'] = $filtres['statut'];
        }
        if (in_array($filtres['type_culture'] ?? '', self::TYPES_CULTURE, true)) {
            $sql .= ' AND c.type_culture = :type';
            $params['type'] = $filtres['type_culture'];
        }
        if (!empty($filtres['auteur'])) {
            $sql .= ' AND c.id_utilisateur = :auteur';
            $params['auteur'] = (int) $filtres['auteur'];
        }
        $sql .= ' ORDER BY COALESCE(c.date_publication, c.date_creation) DESC, c.id_conseil DESC';
        try {
            $req = $db->prepare($sql);
            $req->execute($params);
            return $req->fetchAll();
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // Conseils publiés adaptés aux cultures plantées par l'agriculteur (Module 4) :
    // plantation → parcelle → exploitation (propriétaire) et plantation → culture → catégorie de culture
    public function conseilsPourMesCultures($idUtilisateur, $limite = 3)
    {
        $db = config::getConnexion();
        $req = $db->prepare(self::SELECT_COMPLET . " WHERE c.statut = 'publié' AND c.type_culture IN (
                SELECT kc.nom_categorie
                FROM plantation pl
                JOIN parcelle p           ON p.id_parcelle = pl.id_parcelle
                JOIN exploitation e       ON e.id_exploitation = p.id_exploitation
                JOIN culture cu           ON cu.id_culture = pl.id_culture
                JOIN categorie_culture kc ON kc.id_categorie = cu.id_categorie
                WHERE e.id_utilisateur = :uid)
            ORDER BY c.date_publication DESC LIMIT " . (int) $limite);
        $req->execute(['uid' => $idUtilisateur]);
        return $req->fetchAll();
    }

    public function getConseil($id)
    {
        $db = config::getConnexion();
        $req = $db->prepare(self::SELECT_COMPLET . ' WHERE c.id_conseil = :id');
        $req->execute(['id' => $id]);
        return $req->fetch();
    }

    // CREATE — la date de publication est fixée par le serveur si le conseil est publié (règle CO5)
    public function ajouterConseil($conseil)
    {
        $db = config::getConnexion();
        try {
            $req = $db->prepare("INSERT INTO conseil_agricole (titre, contenu, type_culture, saison, statut, date_creation,
                                     date_publication, id_categorie_conseil, id_utilisateur)
                                 VALUES (:titre, :contenu, :type, :saison, :statut, CURDATE(),
                                     IF(:statut2 = 'publié', CURDATE(), NULL), :cat, :uid)");
            $req->execute($this->valeurs($conseil) + ['statut2' => $conseil->getStatut(), 'uid' => $conseil->getIdUtilisateur()]);
            $this->notifier($db->lastInsertId(), null);
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // UPDATE — l'auteur ne change pas ; la date de publication garde sa valeur si le conseil était déjà publié
    public function modifierConseil($conseil, $id)
    {
        $ancien = $this->getConseil($id);
        $db = config::getConnexion();
        try {
            $req = $db->prepare("UPDATE conseil_agricole SET titre = :titre, contenu = :contenu, type_culture = :type,
                                     saison = :saison, id_categorie_conseil = :cat,
                                     date_publication = IF(:statut2 = 'publié', COALESCE(date_publication, CURDATE()), NULL),
                                     statut = :statut
                                 WHERE id_conseil = :id");
            $req->execute($this->valeurs($conseil) + ['statut2' => $conseil->getStatut(), 'id' => $id]);
            $this->notifier($id, $ancien['statut'] ?? null);
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    private function valeurs($conseil)
    {
        return [
            'titre'   => $conseil->getTitre(),
            'contenu' => $conseil->getContenu(),
            'type'    => $conseil->getTypeCulture(),
            'saison'  => $conseil->getSaison(),
            'statut'  => $conseil->getStatut(),
            'cat'     => $conseil->getIdCategorieConseil()
        ];
    }

    // Publication / refus par l'administrateur (bouton rapide de la liste)
    public function changerStatut($id, $statut)
    {
        if (!in_array($statut, self::STATUTS, true)) {
            return;
        }
        $ancien = $this->getConseil($id);
        $db = config::getConnexion();
        $req = $db->prepare("UPDATE conseil_agricole SET statut = :statut,
                                 date_publication = IF(:statut2 = 'publié', COALESCE(date_publication, CURDATE()), NULL)
                             WHERE id_conseil = :id");
        $req->execute(['statut' => $statut, 'statut2' => $statut, 'id' => $id]);
        $this->notifier($id, $ancien['statut'] ?? null);
    }

    // Bonus : notifications, seulement quand le statut du conseil a changé ($ancienStatut = null pour un ajout)
    //  - « en attente »      → les administrateurs : un conseil est à valider
    //  - « publié » / « refusé » → l'auteur (s'il est agriculteur) : réponse de l'administrateur
    //  - « publié »          → les agriculteurs concernés : nouveau conseil pour leurs cultures
    private function notifier($id, $ancienStatut)
    {
        $c = $this->getConseil($id);
        if (!$c || $c['statut'] === $ancienStatut) {
            return;
        }
        $nc = new NotificationC();
        $titre = '« ' . $c['titre'] . ' »';
        try {
            if ($c['statut'] === 'en attente') {
                $nc->notifierAdmins('Conseil à valider : ' . $titre . ' (' . $c['auteur_prenom'] . ')', 'listeConseils.php');
                return;
            }
            if ($c['auteur_role'] === 'agriculteur') {
                $nc->ajouter($c['id_utilisateur'], 'Votre conseil ' . $titre . ' a été ' . $c['statut'] . '.', 'mesConseils.php');
            }
            if ($c['statut'] === 'publié') {
                $nc->notifierAgriculteurs($c['type_culture'], $c['id_utilisateur'],
                    'Nouveau conseil pour vos cultures : ' . $titre, 'conseil.php?id=' . $id);
            }
        } catch (Exception $e) {
            // table notification absente (module6_notifications.sql pas importé) : le conseil est quand même enregistré
        }
    }

    // DELETE
    public function supprimerConseil($id)
    {
        $db = config::getConnexion();
        try {
            $req = $db->prepare('DELETE FROM conseil_agricole WHERE id_conseil = :id');
            $req->execute(['id' => $id]);
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // Classe CSS du badge de statut
    public static function classeStatut($statut)
    {
        return ['publié' => '', 'en attente' => 'badge-admin', 'refusé' => 'badge-terre'][$statut] ?? '';
    }

    // Validation + règles métier. $idConseil : 0 = ajout.
    public function validerConseil($conseil, $idConseil = 0)
    {
        $erreurs = [];
        $titre = $conseil->getTitre();
        $contenu = $conseil->getContenu();

        // Règle CO1 : titre de 5 à 150 caractères, unique ; contenu de 20 à 3000 caractères
        if (mb_strlen($titre) < 5 || mb_strlen($titre) > 150) {
            $erreurs['titre'] = 'Le titre doit contenir entre 5 et 150 caractères.';
        } else {
            $db = config::getConnexion();
            $req = $db->prepare('SELECT COUNT(*) FROM conseil_agricole WHERE titre = :titre AND id_conseil <> :id');
            $req->execute(['titre' => $titre, 'id' => $idConseil]);
            if ($req->fetchColumn() > 0) {
                $erreurs['titre'] = 'Un conseil porte déjà ce titre.';
            }
        }
        if (mb_strlen($contenu) < 20 || mb_strlen($contenu) > 3000) {
            $erreurs['contenu'] = 'Le contenu doit contenir entre 20 et 3000 caractères.';
        }

        // Règle CO2 : listes fermées et catégorie existante
        if (!in_array($conseil->getTypeCulture(), self::TYPES_CULTURE, true)) {
            $erreurs['type_culture'] = 'Veuillez choisir un type de culture.';
        }
        if (!in_array($conseil->getSaison(), self::SAISONS, true)) {
            $erreurs['saison'] = 'Veuillez choisir une saison.';
        }
        if (!in_array($conseil->getStatut(), self::STATUTS, true)) {
            $erreurs['statut'] = 'Veuillez choisir un statut.';
        }
        $db = config::getConnexion();
        $req = $db->prepare('SELECT COUNT(*) FROM categorie_conseil WHERE id_categorie_conseil = :id');
        $req->execute(['id' => $conseil->getIdCategorieConseil()]);
        if ($req->fetchColumn() == 0) {
            $erreurs['id_categorie_conseil'] = 'Veuillez choisir une catégorie.';
        }
        return $erreurs;
    }
}
?>
