<?php
// Contrôleur des actions agricoles (suite donnée à une observation) : CRUD + JOIN + règles métier.
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Model/ActionAgricole.php';

class ActionAgricoleC
{
    const STATUTS = ['planifiée', 'en cours', 'terminée'];
    const JOURS_PROCHE = 7;      // une action prévue dans 7 jours ou moins est « proche »
    const JOURS_TRAINE = 14;     // une action « en cours » depuis plus de 14 jours est signalée

    // Partie commune : action + observation + parcelle + exploitation + propriétaire (4 JOIN)
    const SELECT_COMPLET = 'SELECT a.*, o.titre AS observation_titre, o.date_observation, o.type_observation, o.id_parcelle,
                p.nom AS parcelle_nom, e.id_utilisateur, u.nom AS proprietaire_nom, u.prenom AS proprietaire_prenom
            FROM action_agricole a
            JOIN observation o  ON o.id_observation = a.id_observation
            JOIN parcelle p     ON p.id_parcelle = o.id_parcelle
            JOIN exploitation e ON e.id_exploitation = p.id_exploitation
            JOIN utilisateur u  ON u.id_utilisateur = e.id_utilisateur';

    // READ : actions. $idUtilisateur = null pour l'admin ; filtres observation et statut.
    public function listeActions($idUtilisateur = null, $idObservation = 0, $statut = '')
    {
        $db = config::getConnexion();
        $sql = self::SELECT_COMPLET . ' WHERE 1 = 1';
        $params = [];
        if ($idUtilisateur !== null) {
            $sql .= ' AND e.id_utilisateur = :uid';
            $params['uid'] = $idUtilisateur;
        }
        if ($idObservation > 0) {
            $sql .= ' AND a.id_observation = :oid';
            $params['oid'] = $idObservation;
        }
        if (in_array($statut, self::STATUTS, true)) {
            $sql .= ' AND a.statut = :statut';
            $params['statut'] = $statut;
        }
        $sql .= ' ORDER BY a.date_action, a.id_action';
        try {
            $req = $db->prepare($sql);
            $req->execute($params);
            return $req->fetchAll();
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    public function getAction($id, $idUtilisateur = null)
    {
        $db = config::getConnexion();
        $sql = self::SELECT_COMPLET . ' WHERE a.id_action = :id';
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
    public function ajouterAction($action)
    {
        $db = config::getConnexion();
        try {
            $req = $db->prepare('INSERT INTO action_agricole (nom_action, description, date_action, statut, id_observation)
                                 VALUES (:nom, :descr, :date, :statut, :oid)');
            $req->execute($this->valeurs($action));
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // UPDATE
    public function modifierAction($action, $id)
    {
        $db = config::getConnexion();
        try {
            $req = $db->prepare('UPDATE action_agricole SET nom_action = :nom, description = :descr, date_action = :date,
                                     statut = :statut, id_observation = :oid WHERE id_action = :id');
            $req->execute($this->valeurs($action) + ['id' => $id]);
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    private function valeurs($action)
    {
        return [
            'nom'    => $action->getNomAction(),
            'descr'  => $action->getDescription(),
            'date'   => $action->getDateAction(),
            'statut' => $action->getStatut(),
            'oid'    => $action->getIdObservation()
        ];
    }

    // DELETE
    public function supprimerAction($id)
    {
        $db = config::getConnexion();
        try {
            $req = $db->prepare('DELETE FROM action_agricole WHERE id_action = :id');
            $req->execute(['id' => $id]);
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // Une action planifiée dont la date est passée est « en retard » (affichage)
    public static function enRetard($action)
    {
        return $action['statut'] === 'planifiée' && $action['date_action'] < date('Y-m-d');
    }

    // Alerte à afficher pour une action, ou null si tout va bien.
    // niveau : 1 = le plus urgent (le niveau 2 est réservé aux observations graves sans action)
    public static function alerte($action)
    {
        // Nombre de jours entre aujourd'hui et la date prévue (négatif si la date est passée)
        $jours = (int) (new DateTime('today'))->diff(new DateTime($action['date_action']))->format('%r%a');
        if ($action['statut'] === 'terminée') {
            return null;
        }
        if (self::enRetard($action)) {
            return ['niveau' => 1, 'type' => 'Action en retard', 'quand' => 'prévue il y a ' . -$jours . ' jour' . ($jours < -1 ? 's' : '')];
        }
        if ($jours < -self::JOURS_TRAINE) {
            return ['niveau' => 3, 'type' => 'Action à terminer', 'quand' => 'en cours depuis ' . -$jours . ' jours'];
        }
        if ($jours >= 0 && $jours <= self::JOURS_PROCHE) {
            return ['niveau' => 4, 'type' => 'Action proche', 'quand' => [0 => "aujourd'hui", 1 => 'demain'][$jours] ?? 'dans ' . $jours . ' jours'];
        }
        return null;
    }

    // Une action peut être terminée si elle ne l'est pas déjà et si sa date n'est pas dans le futur (règle AC3)
    public static function peutTerminer($action)
    {
        return $action['statut'] !== 'terminée' && $action['date_action'] <= date('Y-m-d');
    }

    public static function classeStatut($action)
    {
        if (self::enRetard($action)) {
            return 'badge-terre';
        }
        return ['planifiée' => 'badge-admin', 'en cours' => 'badge-admin', 'terminée' => ''][$action['statut']] ?? '';
    }

    // Validation + règles métier. $idUtilisateur : agriculteur connecté ou null (admin).
    public function validerAction($action, $idUtilisateur = null)
    {
        $erreurs = [];
        $nom = $action->getNomAction();
        $date = $action->getDateAction();
        $statut = $action->getStatut();

        if (mb_strlen($nom) < 3 || mb_strlen($nom) > 150) {
            $erreurs['nom_action'] = "Le nom de l'action doit contenir entre 3 et 150 caractères.";
        }
        if (mb_strlen($action->getDescription()) > 500) {
            $erreurs['description'] = 'La description ne doit pas dépasser 500 caractères.';
        }
        if (!in_array($statut, self::STATUTS, true)) {
            $erreurs['statut'] = 'Veuillez choisir un statut.';
        }

        // Règle AC1 : l'observation doit exister (et concerner une parcelle de l'agriculteur connecté)
        $db = config::getConnexion();
        $sql = 'SELECT o.date_observation FROM observation o
                JOIN parcelle p     ON p.id_parcelle = o.id_parcelle
                JOIN exploitation e ON e.id_exploitation = p.id_exploitation
                WHERE o.id_observation = :oid';
        $params = ['oid' => $action->getIdObservation()];
        if ($idUtilisateur !== null) {
            $sql .= ' AND e.id_utilisateur = :uid';
            $params['uid'] = $idUtilisateur;
        }
        $req = $db->prepare($sql);
        $req->execute($params);
        $dateObservation = $req->fetchColumn();
        if ($dateObservation === false) {
            $erreurs['id_observation'] = 'Veuillez choisir une de vos observations.';
        }

        $d = DateTime::createFromFormat('Y-m-d', $date);
        if (!$d || $d->format('Y-m-d') !== $date) {
            $erreurs['date_action'] = 'Veuillez saisir une date valide.';
        } elseif ($dateObservation !== false && $date < $dateObservation) {
            // Règle AC2 : on agit après avoir observé
            $erreurs['date_action'] = "L'action ne peut pas être antérieure à l'observation (" . date('d/m/Y', strtotime($dateObservation)) . ').';
        } elseif ($statut === 'terminée' && $date > date('Y-m-d')) {
            // Règle AC3 : une action terminée a déjà eu lieu
            $erreurs['date_action'] = 'Une action terminée ne peut pas être dans le futur.';
        } elseif ($date > date('Y-m-d', strtotime('+1 year'))) {
            $erreurs['date_action'] = 'On ne peut pas planifier une action à plus d\'un an.';
        }
        return $erreurs;
    }
}
?>
