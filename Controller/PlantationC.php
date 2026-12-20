<?php
// Contrôleur des plantations (culture plantée sur une parcelle) : CRUD + JOIN + règles métier.
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Model/Plantation.php';

class PlantationC
{
    // Partie commune des requêtes de lecture : 4 JOIN pour récupérer culture, catégorie, parcelle,
    // exploitation et propriétaire. La date de récolte prévue est calculée par MySQL (DATE_ADD).
    const SELECT_COMPLET = 'SELECT pl.*, c.nom AS culture_nom, c.variete, c.duree_cycle, k.nom_categorie,
                p.nom AS parcelle_nom, e.nom AS exploitation_nom, e.id_utilisateur,
                u.nom AS proprietaire_nom, u.prenom AS proprietaire_prenom,
                DATE_ADD(pl.date_plantation, INTERVAL c.duree_cycle DAY) AS date_recolte
            FROM plantation pl
            JOIN culture c      ON c.id_culture = pl.id_culture
            JOIN categorie_culture k    ON k.id_categorie = c.id_categorie
            JOIN parcelle p     ON p.id_parcelle = pl.id_parcelle
            JOIN exploitation e ON e.id_exploitation = p.id_exploitation
            JOIN utilisateur u  ON u.id_utilisateur = e.id_utilisateur';

    // READ : plantations. $idUtilisateur = null pour l'admin (toutes), sinon celles de ses parcelles.
    // Filtres facultatifs : parcelle, catégorie.
    public function listePlantations($idUtilisateur = null, $idParcelle = 0, $idCategorie = 0)
    {
        $db = config::getConnexion();
        $sql = self::SELECT_COMPLET . ' WHERE 1 = 1';
        $params = [];
        if ($idUtilisateur !== null) {
            $sql .= ' AND e.id_utilisateur = :uid';
            $params['uid'] = $idUtilisateur;
        }
        if ($idParcelle > 0) {
            $sql .= ' AND pl.id_parcelle = :pid';
            $params['pid'] = $idParcelle;
        }
        if ($idCategorie > 0) {
            $sql .= ' AND c.id_categorie = :cat';
            $params['cat'] = $idCategorie;
        }
        $sql .= ' ORDER BY pl.date_plantation DESC';
        try {
            $req = $db->prepare($sql);
            $req->execute($params);
            return $req->fetchAll();
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // READ : une plantation. Si $idUtilisateur est donné, la parcelle doit lui appartenir (sinon false).
    public function getPlantation($id, $idUtilisateur = null)
    {
        $db = config::getConnexion();
        $sql = self::SELECT_COMPLET . ' WHERE pl.id_plantation = :id';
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
    public function ajouterPlantation($plantation)
    {
        $db = config::getConnexion();
        try {
            $req = $db->prepare('INSERT INTO plantation (date_plantation, superficie, id_parcelle, id_culture)
                                 VALUES (:date, :sup, :pid, :cid)');
            $req->execute([
                'date' => $plantation->getDatePlantation(),
                'sup'  => $plantation->getSuperficie(),
                'pid'  => $plantation->getIdParcelle(),
                'cid'  => $plantation->getIdCulture()
            ]);
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // UPDATE
    public function modifierPlantation($plantation, $id)
    {
        $db = config::getConnexion();
        try {
            $req = $db->prepare('UPDATE plantation SET date_plantation = :date, superficie = :sup,
                                 id_parcelle = :pid, id_culture = :cid WHERE id_plantation = :id');
            $req->execute([
                'date' => $plantation->getDatePlantation(),
                'sup'  => $plantation->getSuperficie(),
                'pid'  => $plantation->getIdParcelle(),
                'cid'  => $plantation->getIdCulture(),
                'id'   => $id
            ]);
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // DELETE
    public function supprimerPlantation($id)
    {
        $db = config::getConnexion();
        try {
            $req = $db->prepare('DELETE FROM plantation WHERE id_plantation = :id');
            $req->execute(['id' => $id]);
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // Surface déjà plantée sur une parcelle (sans compter la plantation $idExclue, utile en modification)
    public function superficiePlantee($idParcelle, $idExclue = 0)
    {
        $db = config::getConnexion();
        $req = $db->prepare('SELECT COALESCE(SUM(superficie), 0) FROM plantation
                             WHERE id_parcelle = :pid AND id_plantation <> :id');
        $req->execute(['pid' => $idParcelle, 'id' => $idExclue]);
        return (float) $req->fetchColumn();
    }

    // Culture principale (celle qui occupe la plus grande surface) de chaque exploitation et de chaque parcelle.
    // Sert à choisir la photo affichée sur les cartes.
    // Renvoie ['exploitation' => [id => nom de culture], 'parcelle' => [id => nom de culture]].
    public function culturesPrincipales($idUtilisateur = null)
    {
        $db = config::getConnexion();
        $sql = 'SELECT p.id_exploitation, pl.id_parcelle, c.nom
                FROM plantation pl
                JOIN culture c      ON c.id_culture = pl.id_culture
                JOIN parcelle p     ON p.id_parcelle = pl.id_parcelle
                JOIN exploitation e ON e.id_exploitation = p.id_exploitation';
        $params = [];
        if ($idUtilisateur !== null) {
            $sql .= ' WHERE e.id_utilisateur = :uid';
            $params['uid'] = $idUtilisateur;
        }
        $sql .= ' ORDER BY pl.superficie DESC';     // la plus grande surface d'abord
        $req = $db->prepare($sql);
        $req->execute($params);

        $resultat = ['exploitation' => [], 'parcelle' => []];
        foreach ($req->fetchAll() as $ligne) {
            // On ne garde que la première ligne rencontrée (= la plus grande surface)
            if (!isset($resultat['exploitation'][$ligne['id_exploitation']])) {
                $resultat['exploitation'][$ligne['id_exploitation']] = $ligne['nom'];
            }
            if (!isset($resultat['parcelle'][$ligne['id_parcelle']])) {
                $resultat['parcelle'][$ligne['id_parcelle']] = $ligne['nom'];
            }
        }
        return $resultat;
    }

    /* ---------- Bonus : calendrier agricole ---------- */

    // Plantations et récoltes prévues d'un mois ('AAAA-MM'), rangées par numéro de jour
    public function evenementsDuMois($idUtilisateur, $mois)
    {
        $jours = [];
        foreach ($this->listePlantations($idUtilisateur) as $pl) {
            foreach (['plantation' => $pl['date_plantation'], 'recolte' => $pl['date_recolte']] as $type => $date) {
                if (substr($date, 0, 7) === $mois) {
                    $jours[(int) substr($date, 8, 2)][] = ['type' => $type, 'culture' => $pl['culture_nom'],
                                                           'parcelle' => $pl['parcelle_nom']];
                }
            }
        }
        return $jours;
    }

    // Les 5 prochaines récoltes (HAVING car date_recolte est calculée dans le SELECT)
    public function prochainesRecoltes($idUtilisateur)
    {
        $db = config::getConnexion();
        $req = $db->prepare(self::SELECT_COMPLET . ' WHERE e.id_utilisateur = :uid
                            HAVING date_recolte >= CURDATE() ORDER BY date_recolte LIMIT 5');
        $req->execute(['uid' => $idUtilisateur]);
        return $req->fetchAll();
    }

    // Saison d'un mois (1 à 12), avec les mêmes noms que CultureC::SAISONS
    public static function saisonDuMois($mois)
    {
        $saisons = [12 => 'hiver', 1 => 'hiver', 2 => 'hiver', 3 => 'printemps', 4 => 'printemps', 5 => 'printemps',
                    6 => 'été', 7 => 'été', 8 => 'été', 9 => 'automne', 10 => 'automne', 11 => 'automne'];
        return $saisons[$mois];
    }

    // Statut affiché à l'agriculteur : comparaison de la date de récolte prévue avec aujourd'hui
    // $datePlantation (facultatif) : une plantation dont la date est dans le futur est « Planifiée »
    public static function statut($dateRecolte, $datePlantation = null)
    {
        if ($datePlantation !== null && $datePlantation > date('Y-m-d')) {
            return 'Planifiée';
        }
        return $dateRecolte <= date('Y-m-d') ? 'Prête à récolter' : 'En croissance';
    }

    /* ---------- Alertes visuelles des plantations planifiées ---------- */

    const JOURS_ALERTE = 7;     // une plantation prévue dans 7 jours ou moins est « proche »

    // Nombre de jours entre aujourd'hui et la date de plantation (négatif si la date est passée)
    public static function joursAvantPlantation($datePlantation)
    {
        return (int) (new DateTime('today'))->diff(new DateTime($datePlantation))->format('%r%a');
    }

    public static function plantationProche($datePlantation)
    {
        $jours = self::joursAvantPlantation($datePlantation);
        return $jours > 0 && $jours <= self::JOURS_ALERTE;
    }

    // Compte à rebours affiché : « demain », « dans 12 jours », ou '' si la date n'est pas dans le futur
    public static function compteARebours($datePlantation)
    {
        $jours = self::joursAvantPlantation($datePlantation);
        if ($jours <= 0) {
            return '';
        }
        return $jours === 1 ? 'demain' : 'dans ' . $jours . ' jours';
    }

    // Classe CSS du badge selon le texte renvoyé par statut()
    public static function classeStatut($statut)
    {
        return ['Planifiée' => 'badge-planifiee', 'Prête à récolter' => 'badge-prete'][$statut] ?? '';
    }

    // Validation + règles métier. $idPlantation : 0 = ajout. $idUtilisateur : agriculteur connecté ou null (admin).
    public function validerPlantation($plantation, $idPlantation = 0, $idUtilisateur = null)
    {
        $erreurs = [];
        $date = $plantation->getDatePlantation();
        $sup = $plantation->getSuperficie();
        $db = config::getConnexion();

        // Règle PL3 : date réelle, entre 1950 et un an après aujourd'hui (date future = plantation planifiée)
        $d = DateTime::createFromFormat('Y-m-d', $date);
        if (!$d || $d->format('Y-m-d') !== $date || $date < '1950-01-01') {
            $erreurs['date_plantation'] = 'Veuillez saisir une date valide.';
        } elseif ($date > date('Y-m-d', strtotime('+1 year'))) {
            $erreurs['date_plantation'] = 'On ne peut pas planifier une plantation à plus d\'un an.';
        }

        if (!is_numeric($sup) || $sup <= 0) {
            $erreurs['superficie'] = 'La superficie doit être un nombre positif (en hectares).';
        }

        // La culture doit exister dans le catalogue
        $req = $db->prepare('SELECT COUNT(*) FROM culture WHERE id_culture = :id');
        $req->execute(['id' => $plantation->getIdCulture()]);
        if ($req->fetchColumn() == 0) {
            $erreurs['id_culture'] = 'Veuillez choisir une culture du catalogue.';
        }

        // Règle PL1 : la parcelle doit exister (et appartenir à l'agriculteur connecté)
        $sql = 'SELECT p.* FROM parcelle p JOIN exploitation e ON e.id_exploitation = p.id_exploitation
                WHERE p.id_parcelle = :pid';
        $params = ['pid' => $plantation->getIdParcelle()];
        if ($idUtilisateur !== null) {
            $sql .= ' AND e.id_utilisateur = :uid';
            $params['uid'] = $idUtilisateur;
        }
        $req = $db->prepare($sql);
        $req->execute($params);
        $parcelle = $req->fetch();
        if (!$parcelle) {
            $erreurs['id_parcelle'] = 'Veuillez choisir une de vos parcelles.';
            return $erreurs;
        }

        // Règle PL2 : la surface plantée totale ne dépasse pas la superficie de la parcelle
        if (is_numeric($sup) && $sup > 0) {
            $libre = $parcelle['superficie'] - $this->superficiePlantee($plantation->getIdParcelle(), $idPlantation);
            if ($sup > $libre) {
                $erreurs['superficie'] = 'Surface insuffisante : il reste ' . number_format($libre, 2, ',', ' ')
                    . ' ha libres sur « ' . $parcelle['nom'] . ' ».';
            }
        }
        return $erreurs;
    }
}
?>
