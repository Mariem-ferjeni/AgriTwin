<?php
// Contrôleur des interventions agricoles (sur une parcelle) : CRUD + JOIN + règles métier.
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Model/Intervention.php';

class InterventionC
{
    // Listes fermées : servent à afficher les <select> et à valider en PHP (in_array)
    const TYPES = ['labour', 'semis', 'irrigation', 'fertilisation', 'traitement', 'désherbage', 'taille', 'récolte'];
    const STATUTS = ['planifiée', 'réalisée'];

    // READ : interventions avec parcelle, exploitation et propriétaire (JOIN).
    // $idParcelle : 0 = toutes ; $idUtilisateur : null = admin (tout), sinon ses parcelles ; $statut : '' = tous.
    public function listeInterventions($idParcelle = 0, $idUtilisateur = null, $statut = '')
    {
        $db = config::getConnexion();
        $sql = 'SELECT i.*, p.nom AS parcelle_nom, e.nom AS exploitation_nom,
                       u.nom AS proprietaire_nom, u.prenom AS proprietaire_prenom
                FROM intervention i
                JOIN parcelle p     ON p.id_parcelle = i.id_parcelle
                JOIN exploitation e ON e.id_exploitation = p.id_exploitation
                JOIN utilisateur u  ON u.id_utilisateur = e.id_utilisateur
                WHERE 1 = 1';
        $params = [];
        if ($idParcelle > 0) {
            $sql .= ' AND i.id_parcelle = :pid';
            $params['pid'] = $idParcelle;
        }
        if ($idUtilisateur !== null) {
            $sql .= ' AND e.id_utilisateur = :uid';
            $params['uid'] = $idUtilisateur;
        }
        if (in_array($statut, self::STATUTS, true)) {
            $sql .= ' AND i.statut = :statut';
            $params['statut'] = $statut;
        }
        $sql .= ' ORDER BY i.date_intervention DESC, i.id_intervention DESC';
        try {
            $req = $db->prepare($sql);
            $req->execute($params);
            return $req->fetchAll();
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // READ : une intervention. Si $idUtilisateur est donné, la parcelle doit lui appartenir (sinon false).
    public function getIntervention($id, $idUtilisateur = null)
    {
        $db = config::getConnexion();
        $sql = 'SELECT i.*, p.nom AS parcelle_nom
                FROM intervention i
                JOIN parcelle p     ON p.id_parcelle = i.id_parcelle
                JOIN exploitation e ON e.id_exploitation = p.id_exploitation
                WHERE i.id_intervention = :id';
        $params = ['id' => $id];
        if ($idUtilisateur !== null) {
            $sql .= ' AND e.id_utilisateur = :uid';
            $params['uid'] = $idUtilisateur;
        }
        $req = $db->prepare($sql);
        $req->execute($params);
        return $req->fetch();
    }

    // CREATE
    public function ajouterIntervention($intervention)
    {
        $db = config::getConnexion();
        try {
            $req = $db->prepare('INSERT INTO intervention (type_intervention, date_intervention, statut, cout, description, id_parcelle)
                                 VALUES (:type, :date, :statut, :cout, :descr, :pid)');
            $req->execute($this->valeurs($intervention));
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // UPDATE
    public function modifierIntervention($intervention, $id)
    {
        $db = config::getConnexion();
        try {
            $req = $db->prepare('UPDATE intervention SET type_intervention = :type, date_intervention = :date, statut = :statut,
                                 cout = :cout, description = :descr, id_parcelle = :pid WHERE id_intervention = :id');
            $req->execute($this->valeurs($intervention) + ['id' => $id]);
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    private function valeurs($intervention)
    {
        return [
            'type'   => $intervention->getTypeIntervention(),
            'date'   => $intervention->getDateIntervention(),
            'statut' => $intervention->getStatut(),
            'cout'   => $intervention->getCout(),
            'descr'  => $intervention->getDescription(),
            'pid'    => $intervention->getIdParcelle()
        ];
    }

    // DELETE
    public function supprimerIntervention($id)
    {
        $db = config::getConnexion();
        try {
            $req = $db->prepare('DELETE FROM intervention WHERE id_intervention = :id');
            $req->execute(['id' => $id]);
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // Une intervention planifiée dont la date est passée est « en retard » (affichage)
    public static function enRetard($intervention)
    {
        return $intervention['statut'] === 'planifiée' && $intervention['date_intervention'] < date('Y-m-d');
    }

    // Validation + règles métier. Renvoie ['champ' => 'message'] ; tableau vide = valide.
    // $idIntervention : 0 = ajout ; $idUtilisateur : agriculteur connecté ou null (admin).
    public function validerIntervention($intervention, $idIntervention = 0, $idUtilisateur = null)
    {
        $erreurs = [];
        $type = $intervention->getTypeIntervention();
        $statut = $intervention->getStatut();
        $date = $intervention->getDateIntervention();
        $cout = $intervention->getCout();

        // Règle I2 : type et statut choisis dans les listes
        if (!in_array($type, self::TYPES, true)) {
            $erreurs['type_intervention'] = "Veuillez choisir un type d'intervention.";
        }
        if (!in_array($statut, self::STATUTS, true)) {
            $erreurs['statut'] = 'Veuillez choisir un statut.';
        }

        // Règle I3 : réalisée => date passée ou aujourd'hui ; planifiée => aujourd'hui ou plus tard (2 ans maximum)
        $d = DateTime::createFromFormat('Y-m-d', $date);
        if (!$d || $d->format('Y-m-d') !== $date || $date < '2000-01-01') {
            $erreurs['date_intervention'] = 'Veuillez saisir une date valide.';
        } elseif ($statut === 'réalisée' && $date > date('Y-m-d')) {
            $erreurs['date_intervention'] = 'Une intervention réalisée ne peut pas être dans le futur.';
        } elseif ($statut === 'planifiée' && $date < date('Y-m-d')) {
            $erreurs['date_intervention'] = "Une intervention planifiée doit être prévue aujourd'hui ou plus tard.";
        } elseif ($date > date('Y-m-d', strtotime('+2 years'))) {
            $erreurs['date_intervention'] = 'On ne peut pas planifier à plus de 2 ans.';
        }

        // Règle I4 : coût entre 0 et 100 000 DT
        if (!is_numeric($cout) || $cout < 0 || $cout > 100000) {
            $erreurs['cout'] = 'Le coût doit être un nombre entre 0 et 100 000 DT.';
        }
        if (mb_strlen($intervention->getDescription()) > 255) {
            $erreurs['description'] = 'La description ne doit pas dépasser 255 caractères.';
        }

        // Règle I1 : la parcelle doit exister (et appartenir à l'agriculteur connecté dans le Front Office)
        $db = config::getConnexion();
        $sql = 'SELECT COUNT(*) FROM parcelle p JOIN exploitation e ON e.id_exploitation = p.id_exploitation
                WHERE p.id_parcelle = :pid';
        $params = ['pid' => $intervention->getIdParcelle()];
        if ($idUtilisateur !== null) {
            $sql .= ' AND e.id_utilisateur = :uid';
            $params['uid'] = $idUtilisateur;
        }
        $req = $db->prepare($sql);
        $req->execute($params);
        if ($req->fetchColumn() == 0) {
            $erreurs['id_parcelle'] = 'Veuillez choisir une de vos parcelles.';
            return $erreurs;
        }

        // Règle I5 : pas deux interventions du même type sur la même parcelle le même jour
        if (empty($erreurs)) {
            $req = $db->prepare('SELECT COUNT(*) FROM intervention WHERE id_parcelle = :pid AND type_intervention = :type
                                 AND date_intervention = :date AND id_intervention <> :id');
            $req->execute(['pid' => $intervention->getIdParcelle(), 'type' => $type, 'date' => $date, 'id' => $idIntervention]);
            if ($req->fetchColumn() > 0) {
                $erreurs['type_intervention'] = 'Cette intervention existe déjà ce jour-là sur cette parcelle.';
            }
        }
        return $erreurs;
    }
}
?>
