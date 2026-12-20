<?php
// Contrôleur des conseils agricoles : CRUD + JOIN (catégorie, auteur) + filtres + règles métier.
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Model/ConseilAgricole.php';
require_once __DIR__ . '/NotificationC.php';
require_once __DIR__ . '/ObservationC.php';      // observations non résolues (Module 7)
require_once __DIR__ . '/SimulationC.php';       // paysage3D() : retrouve la région à partir de la localisation

class ConseilAgricoleC
{
    // Listes fermées : servent aux <select> et à la validation PHP (in_array)
    const TYPES_CULTURE = ['Toutes cultures', 'Céréales', 'Arbres fruitiers', 'Maraîchage', 'Fourrages'];
    const SAISONS = ['printemps', 'été', 'automne', 'hiver', "toute l'année"];
    const STATUTS = ['en attente', 'publié', 'refusé'];

    // Climat habituel de chaque région (noms de régions : SimulationC::PAYSAGES_3D) => [climat, sujets plus utiles].
    // Un sujet est un mot cherché dans le nom de la catégorie du conseil (ex. « irrigation »).
    const CLIMATS = [
        'oasis'     => ['très sec', ['irrigation', 'sol']],
        'steppe'    => ['sec', ['irrigation', 'sol']],
        'oliveraie' => ['sec', ['irrigation']],
        'cap_bon'   => ['doux', ['protection']],
        'nord'      => ['humide', ['protection']],
    ];
    // Sujets utiles pour chaque type d'observation du journal (Module 7)
    const SUJETS_OBSERVATION = [
        'maladie' => ['protection'], 'ravageurs' => ['protection'], 'sécheresse' => ['irrigation'],
        'irrigation' => ['irrigation'], 'sol' => ['sol', 'fertilisation'],
    ];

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

    /* ---------- Conseils personnalisés : culture + saison + climat + observations ---------- */

    // Saison d'une date, d'après son mois : 3-5 printemps, 6-8 été, 9-11 automne, 12-2 hiver
    public static function saison($date = 'today')
    {
        $mois = (int) date('n', strtotime($date));
        return ['hiver', 'printemps', 'été', 'automne'][intdiv($mois % 12, 3)];
    }

    public static function saisonSuivante($saison)
    {
        return ['hiver' => 'printemps', 'printemps' => 'été', 'été' => 'automne', 'automne' => 'hiver'][$saison];
    }

    // Situation de l'agriculteur : ses cultures plantées (avec leur parcelle et le climat du lieu)
    // et ses observations qui ne sont pas encore résolues
    public function situation($idUtilisateur)
    {
        $db = config::getConnexion();
        $req = $db->prepare('SELECT DISTINCT p.id_parcelle, cu.nom AS culture, kc.nom_categorie AS type_culture,
                    e.localisation AS lieu, p.localisation AS parcelle_lieu
                FROM plantation pl
                JOIN parcelle p           ON p.id_parcelle = pl.id_parcelle
                JOIN exploitation e       ON e.id_exploitation = p.id_exploitation
                JOIN culture cu           ON cu.id_culture = pl.id_culture
                JOIN categorie_culture kc ON kc.id_categorie = cu.id_categorie
                WHERE e.id_utilisateur = :uid
                ORDER BY cu.nom');
        $req->execute(['uid' => $idUtilisateur]);
        $cultures = $req->fetchAll();
        foreach ($cultures as $i => $cu) {
            $cultures[$i]['region'] = SimulationC::paysage3D($cu['lieu'], $cu['parcelle_lieu']);
            $cultures[$i]['lieu'] = trim(explode(',', $cu['lieu'])[0]);      // « Sidi Thabet, Ariana » -> « Sidi Thabet »
        }
        $observations = array_filter((new ObservationC())->listeObservations($idUtilisateur),
            fn($o) => ObservationC::etat($o) !== 'résolue');
        return ['cultures' => $cultures, 'observations' => $observations];
    }

    // Vrai si la catégorie du conseil parle d'un des sujets (ex. « irrigation »)
    private static function parleDe($conseil, $sujets)
    {
        foreach ($sujets as $sujet) {
            if (str_contains(mb_strtolower($conseil['categorie_nom']), $sujet)) {
                return true;
            }
        }
        return false;
    }

    // Pourquoi ce conseil concerne l'agriculteur : liste de raisons [icône, texte], ou [] s'il ne le concerne pas.
    // La première raison est toujours la culture ; le climat et une observation peuvent s'ajouter.
    public static function raisons($conseil, $situation)
    {
        // 1. Culture : le conseil doit parler d'un type de culture planté (ou de toutes les cultures)
        $pourToutes = $conseil['type_culture'] === 'Toutes cultures';
        $concernees = array_filter($situation['cultures'], fn($cu) => $pourToutes || $cu['type_culture'] === $conseil['type_culture']);
        if (empty($concernees) && !$pourToutes) {
            return [];
        }
        $noms = array_unique(array_column($concernees, 'culture'));
        $raisons = [['culture', $pourToutes ? 'Utile pour toutes les cultures' : implode(', ', $noms)]];

        // 2. Climat : le sujet du conseil est important dans la région d'une de ces cultures
        foreach ($concernees as $cu) {
            [$climat, $sujets] = self::CLIMATS[$cu['region']] ?? ['', []];
            if (self::parleDe($conseil, $sujets)) {
                $raisons[] = ['pluie', 'Climat ' . $climat . ' à ' . $cu['lieu']];
                break;                                  // une seule région suffit
            }
        }

        // 3. Observation non résolue sur une parcelle où pousse une de ces cultures
        foreach ($situation['observations'] as $o) {
            if (in_array($o['id_parcelle'], array_column($concernees, 'id_parcelle'))
                && self::parleDe($conseil, self::SUJETS_OBSERVATION[$o['type_observation']] ?? [])) {
                $raisons[] = ['observation', 'Observation : ' . mb_strimwidth($o['titre'], 0, 45, '…')];
                break;
            }
        }
        return $raisons;
    }

    // Conseils publiés pour l'agriculteur : « moment » (saison actuelle ou toute l'année) et « avenir » (saison prochaine).
    // Les conseils qui ont le plus de raisons passent en premier ; à égalité, le plus récent d'abord.
    public function conseilsPourMoi($situation, $saison)
    {
        $resultat = ['moment' => [], 'avenir' => []];
        foreach ($this->listeConseils(['statut' => 'publié']) as $c) {
            $c['raisons'] = self::raisons($c, $situation);
            if (empty($c['raisons'])) {
                continue;
            }
            if ($c['saison'] === $saison || $c['saison'] === "toute l'année") {
                $resultat['moment'][] = $c;
            } elseif ($c['saison'] === self::saisonSuivante($saison)) {
                $resultat['avenir'][] = $c;
            }
        }
        $tri = fn($x, $y) => count($y['raisons']) <=> count($x['raisons']);
        usort($resultat['moment'], $tri);
        usort($resultat['avenir'], $tri);
        return ['moment' => array_slice($resultat['moment'], 0, 6), 'avenir' => array_slice($resultat['avenir'], 0, 3)];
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
