<?php
// Contrôleur des observations (journal de bord) : CRUD + JOIN + photo + règles métier.
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Model/Observation.php';

class ObservationC
{
    const TYPES = ['maladie', 'sécheresse', 'croissance', 'sol', 'ravageurs', 'irrigation', 'autre'];
    const GRAVITES = ['faible', 'moyenne', 'élevée'];
    const ETATS = ['à traiter', 'en traitement', 'résolue'];     // calculés par etat(), pas enregistrés en base
    const DOSSIER_PHOTOS = __DIR__ . '/../View/assets/uploads/';
    const PHOTO_MAX = 2 * 1024 * 1024;     // 2 Mo
    const FORMATS_PHOTO = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    // Partie commune : observation + parcelle + exploitation + propriétaire (3 JOIN) + nombre d'actions (sous-requêtes)
    const SELECT_COMPLET = "SELECT o.*, p.nom AS parcelle_nom, p.type_sol, e.nom AS exploitation_nom, e.id_utilisateur,
                u.nom AS proprietaire_nom, u.prenom AS proprietaire_prenom,
                (SELECT COUNT(*) FROM action_agricole a WHERE a.id_observation = o.id_observation) AS nb_actions,
                (SELECT COUNT(*) FROM action_agricole a WHERE a.id_observation = o.id_observation AND a.statut = 'terminée') AS nb_terminees
            FROM observation o
            JOIN parcelle p     ON p.id_parcelle = o.id_parcelle
            JOIN exploitation e ON e.id_exploitation = p.id_exploitation
            JOIN utilisateur u  ON u.id_utilisateur = e.id_utilisateur";

    // READ : observations. $idUtilisateur = null pour l'admin ; filtres parcelle, type et gravité.
    public function listeObservations($idUtilisateur = null, $idParcelle = 0, $type = '', $gravite = '')
    {
        $db = config::getConnexion();
        $sql = self::SELECT_COMPLET . ' WHERE 1 = 1';
        $params = [];
        if ($idUtilisateur !== null) {
            $sql .= ' AND e.id_utilisateur = :uid';
            $params['uid'] = $idUtilisateur;
        }
        if ($idParcelle > 0) {
            $sql .= ' AND o.id_parcelle = :pid';
            $params['pid'] = $idParcelle;
        }
        if (in_array($type, self::TYPES, true)) {
            $sql .= ' AND o.type_observation = :type';
            $params['type'] = $type;
        }
        if (in_array($gravite, self::GRAVITES, true)) {
            $sql .= ' AND o.gravite = :gravite';
            $params['gravite'] = $gravite;
        }
        $sql .= ' ORDER BY o.date_observation DESC, o.id_observation DESC';
        try {
            $req = $db->prepare($sql);
            $req->execute($params);
            return $req->fetchAll();
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // READ : une observation. Si $idUtilisateur est donné, la parcelle doit lui appartenir (sinon false).
    public function getObservation($id, $idUtilisateur = null)
    {
        $db = config::getConnexion();
        $sql = self::SELECT_COMPLET . ' WHERE o.id_observation = :id';
        $params = ['id' => $id];
        if ($idUtilisateur !== null) {
            $sql .= ' AND e.id_utilisateur = :uid';
            $params['uid'] = $idUtilisateur;
        }
        $req = $db->prepare($sql);
        $req->execute($params);
        return $req->fetch();
    }

    // CREATE : renvoie l'identifiant de la nouvelle observation
    public function ajouterObservation($observation)
    {
        $db = config::getConnexion();
        try {
            $req = $db->prepare('INSERT INTO observation (titre, type_observation, gravite, description, date_observation, photo, id_parcelle)
                                 VALUES (:titre, :type, :gravite, :descr, :date, :photo, :pid)');
            $req->execute($this->valeurs($observation));
            return $db->lastInsertId();
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // UPDATE
    public function modifierObservation($observation, $id)
    {
        $db = config::getConnexion();
        try {
            $req = $db->prepare('UPDATE observation SET titre = :titre, type_observation = :type, gravite = :gravite,
                                     description = :descr, date_observation = :date, photo = :photo, id_parcelle = :pid
                                 WHERE id_observation = :id');
            $req->execute($this->valeurs($observation) + ['id' => $id]);
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    private function valeurs($observation)
    {
        return [
            'titre'   => $observation->getTitre(),
            'type'    => $observation->getTypeObservation(),
            'gravite' => $observation->getGravite(),
            'descr'   => $observation->getDescription(),
            'date'    => $observation->getDateObservation(),
            'photo'   => $observation->getPhoto(),
            'pid'     => $observation->getIdParcelle()
        ];
    }

    // DELETE : ses actions partent en cascade ; sa photo est effacée du disque
    public function supprimerObservation($observation)
    {
        $db = config::getConnexion();
        try {
            $req = $db->prepare('DELETE FROM observation WHERE id_observation = :id');
            $req->execute(['id' => $observation['id_observation']]);
            self::effacerPhoto($observation['photo']);
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    /* ---------- Photo (règle OB4) ---------- */

    // Enregistre la photo envoyée. Renvoie [nomDuFichier ou null, message d'erreur ou null].
    public static function enregistrerPhoto($fichier)
    {
        if (!isset($fichier) || $fichier['error'] === UPLOAD_ERR_NO_FILE) {
            return [null, null];                                     // pas de photo : c'est permis
        }
        if ($fichier['error'] !== UPLOAD_ERR_OK || $fichier['size'] > self::PHOTO_MAX) {
            return [null, 'La photo ne doit pas dépasser 2 Mo.'];
        }
        // Le type est lu dans le CONTENU du fichier (pas dans son nom, qu'on peut falsifier)
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($fichier['tmp_name']);
        if (!isset(self::FORMATS_PHOTO[$mime]) || getimagesize($fichier['tmp_name']) === false) {
            return [null, 'Choisissez une image JPG, PNG ou WEBP.'];
        }
        if (!is_dir(self::DOSSIER_PHOTOS)) {
            mkdir(self::DOSSIER_PHOTOS, 0755, true);
        }
        // Nom aléatoire : impossible de deviner ou d'écraser un autre fichier
        $nom = 'obs_' . bin2hex(random_bytes(12)) . '.' . self::FORMATS_PHOTO[$mime];
        if (!move_uploaded_file($fichier['tmp_name'], self::DOSSIER_PHOTOS . $nom)) {
            return [null, "La photo n'a pas pu être enregistrée."];
        }
        return [$nom, null];
    }

    // Photo finale d'un formulaire : nouvelle photo, ancienne photo gardée, ou aucune (case « retirer la photo »).
    // Renvoie [nomDuFichier ou null, message d'erreur ou null]. L'ancienne photo remplacée est effacée du disque.
    public static function traiterPhoto($fichier, $ancienne, $retirer)
    {
        [$nouvelle, $erreur] = self::enregistrerPhoto($fichier);
        if ($erreur) {
            return [$ancienne, $erreur];
        }
        if ($nouvelle || $retirer) {
            self::effacerPhoto($ancienne);
            return [$nouvelle, null];
        }
        return [$ancienne, null];
    }

    public static function effacerPhoto($nom)
    {
        if ($nom && is_file(self::DOSSIER_PHOTOS . basename($nom))) {
            unlink(self::DOSSIER_PHOTOS . basename($nom));
        }
    }

    // Adresse de la photo pour l'affichage. Sans photo envoyée : une image selon le type d'observation.
    public static function urlPhoto($observation)
    {
        if ($observation['photo']) {
            return '../assets/uploads/' . rawurlencode($observation['photo']);
        }
        $images = ['irrigation' => 'arrosage', 'sécheresse' => 'arrosage', 'maladie' => 'mains', 'ravageurs' => 'mains',
                   'sol' => 'tracteur', 'croissance' => 'champ'];
        return '../assets/images/' . ($images[$observation['type_observation']] ?? 'champ') . '.jpg';
    }

    /* ---------- État calculé (règle OB5) ---------- */

    // « à traiter » (aucune action), « en traitement » (actions pas toutes terminées), « résolue » (toutes terminées)
    public static function etat($observation)
    {
        if ($observation['nb_actions'] == 0) {
            return 'à traiter';
        }
        return $observation['nb_terminees'] == $observation['nb_actions'] ? 'résolue' : 'en traitement';
    }

    // Garde seulement les observations dans l'état choisi (l'état est calculé, on ne peut donc pas le filtrer en SQL simple)
    public static function filtrerParEtat($liste, $etat)
    {
        if (!in_array($etat, self::ETATS, true)) {
            return $liste;
        }
        return array_values(array_filter($liste, fn($o) => self::etat($o) === $etat));
    }

    // Part des actions terminées, en % (0 s'il n'y a aucune action)
    public static function progression($observation)
    {
        return $observation['nb_actions'] > 0 ? round($observation['nb_terminees'] / $observation['nb_actions'] * 100) : 0;
    }

    public static function classeEtat($etat)
    {
        return ['à traiter' => 'badge-terre', 'en traitement' => 'badge-admin', 'résolue' => ''][$etat] ?? '';
    }

    public static function classeGravite($gravite)
    {
        return ['faible' => '', 'moyenne' => 'badge-admin', 'élevée' => 'badge-terre'][$gravite] ?? '';
    }

    // Validation + règles métier. $idObservation : 0 = ajout ; $idUtilisateur : agriculteur connecté ou null (admin).
    public function validerObservation($observation, $idObservation = 0, $idUtilisateur = null)
    {
        $erreurs = [];
        $titre = $observation->getTitre();
        $date = $observation->getDateObservation();

        // Règle OB3 : longueurs et listes fermées
        if (mb_strlen($titre) < 3 || mb_strlen($titre) > 150) {
            $erreurs['titre'] = 'Le titre doit contenir entre 3 et 150 caractères.';
        }
        if (!in_array($observation->getTypeObservation(), self::TYPES, true)) {
            $erreurs['type_observation'] = "Veuillez choisir un type d'observation.";
        }
        if (!in_array($observation->getGravite(), self::GRAVITES, true)) {
            $erreurs['gravite'] = 'Veuillez choisir une gravité.';
        }
        $longueur = mb_strlen($observation->getDescription());
        if ($longueur < 10 || $longueur > 2000) {
            $erreurs['description'] = 'La description doit contenir entre 10 et 2000 caractères.';
        }

        // Règle OB2 : date réelle, pas dans le futur (on observe ce qui s'est passé)
        $d = DateTime::createFromFormat('Y-m-d', $date);
        if (!$d || $d->format('Y-m-d') !== $date || $date < '2000-01-01') {
            $erreurs['date_observation'] = 'Veuillez saisir une date valide.';
        } elseif ($date > date('Y-m-d')) {
            $erreurs['date_observation'] = 'Une observation ne peut pas être datée dans le futur.';
        } elseif ($idObservation > 0) {
            // Règle OB2 bis : l'observation ne peut pas être postérieure à ses actions déjà enregistrées
            $premiere = $this->premiereDateAction($idObservation);
            if ($premiere && $date > $premiere) {
                $erreurs['date_observation'] = 'Une action de cette observation date du ' . date('d/m/Y', strtotime($premiere))
                    . " : l'observation ne peut pas être plus tardive.";
            }
        }

        // Règle OB1 : la parcelle doit exister (et appartenir à l'agriculteur connecté)
        $db = config::getConnexion();
        $sql = 'SELECT COUNT(*) FROM parcelle p JOIN exploitation e ON e.id_exploitation = p.id_exploitation WHERE p.id_parcelle = :pid';
        $params = ['pid' => $observation->getIdParcelle()];
        if ($idUtilisateur !== null) {
            $sql .= ' AND e.id_utilisateur = :uid';
            $params['uid'] = $idUtilisateur;
        }
        $req = $db->prepare($sql);
        $req->execute($params);
        if ($req->fetchColumn() == 0) {
            $erreurs['id_parcelle'] = 'Veuillez choisir une de vos parcelles.';
        }
        return $erreurs;
    }

    // Date de la première action d'une observation (null s'il n'y en a pas)
    public function premiereDateAction($idObservation)
    {
        $db = config::getConnexion();
        $req = $db->prepare('SELECT MIN(date_action) FROM action_agricole WHERE id_observation = :id');
        $req->execute(['id' => $idObservation]);
        return $req->fetchColumn();
    }
}
?>
