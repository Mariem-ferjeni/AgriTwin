<?php
// Contrôleur des semences (catalogue géré par l'administrateur) : CRUD + validation + calcul d'adaptabilité.
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Model/Semence.php';
require_once __DIR__ . '/ParcelleC.php';

class SemenceC
{
    const TYPES = ['céréale', 'légume', 'légumineuse', 'fourrage'];

    // READ : semences avec le nombre de recommandations (LEFT JOIN + GROUP BY) + filtres facultatifs
    public function listeSemences($recherche = '', $type = '', $sol = '')
    {
        $db = config::getConnexion();
        $sql = 'SELECT se.*, COUNT(r.id_recommandation) AS nb_recommandations
                FROM semence se
                LEFT JOIN recommandation_semence r ON r.id_semence = se.id_semence
                WHERE 1 = 1';
        $params = [];
        if ($recherche !== '') {
            $sql .= ' AND (se.nom LIKE :rech OR se.variete LIKE :rech2)';
            $params['rech'] = '%' . $recherche . '%';
            $params['rech2'] = '%' . $recherche . '%';
        }
        if (in_array($type, self::TYPES, true)) {
            $sql .= ' AND se.type_culture = :type';
            $params['type'] = $type;
        }
        if (in_array($sol, ParcelleC::TYPES_SOL, true)) {
            // FIND_IN_SET : cherche un mot dans une liste séparée par des virgules
            $sql .= ' AND FIND_IN_SET(:sol, se.sols_adaptes) > 0';
            $params['sol'] = $sol;
        }
        $sql .= ' GROUP BY se.id_semence ORDER BY se.nom, se.variete';
        try {
            $req = $db->prepare($sql);
            $req->execute($params);
            return $req->fetchAll();
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    public function getSemence($id)
    {
        $db = config::getConnexion();
        $req = $db->prepare('SELECT * FROM semence WHERE id_semence = :id');
        $req->execute(['id' => $id]);
        return $req->fetch();
    }

    // CREATE
    public function ajouterSemence($semence)
    {
        $db = config::getConnexion();
        try {
            $req = $db->prepare('INSERT INTO semence (nom, variete, type_culture, sols_adaptes, resistance_secheresse,
                                     besoins_traitement, description)
                                 VALUES (:nom, :variete, :type, :sols, :resistance, :traitement, :descr)');
            $req->execute($this->valeurs($semence));
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // UPDATE — les niveaux d'adaptabilité de ses recommandations sont ensuite recalculés (règle RS3)
    public function modifierSemence($semence, $id)
    {
        $db = config::getConnexion();
        try {
            $req = $db->prepare('UPDATE semence SET nom = :nom, variete = :variete, type_culture = :type, sols_adaptes = :sols,
                                     resistance_secheresse = :resistance, besoins_traitement = :traitement, description = :descr
                                 WHERE id_semence = :id');
            $req->execute($this->valeurs($semence) + ['id' => $id]);
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    private function valeurs($semence)
    {
        return [
            'nom'        => $semence->getNom(),
            'variete'    => $semence->getVariete(),
            'type'       => $semence->getTypeCulture(),
            'sols'       => implode(',', $semence->getSolsAdaptes()),     // tableau -> « argileux,limoneux »
            'resistance' => $semence->getResistanceSecheresse(),
            'traitement' => $semence->getBesoinsTraitement(),
            'descr'      => $semence->getDescription()
        ];
    }

    // DELETE — Règle SE3 : refusé si la semence est encore recommandée sur une parcelle.
    public function supprimerSemence($id)
    {
        $db = config::getConnexion();
        $req = $db->prepare('SELECT COUNT(*) FROM recommandation_semence WHERE id_semence = :id');
        $req->execute(['id' => $id]);
        if ($req->fetchColumn() > 0) {
            return false;
        }
        $req = $db->prepare('DELETE FROM semence WHERE id_semence = :id');
        $req->execute(['id' => $id]);
        return true;
    }

    /* ---------- Niveau d'adaptabilité ---------- */

    // Score de 0 à 100 d'une semence sur une parcelle :
    //  - type de sol de la parcelle adapté à la semence : 60 points (sinon 15)
    //  - résistance à la sécheresse (1 à 5) : 8 points par niveau (8 à 40)
    public static function niveauAdaptabilite($solsAdaptes, $resistanceSecheresse, $typeSolParcelle)
    {
        return self::detailAdaptabilite($solsAdaptes, $resistanceSecheresse, $typeSolParcelle)['total'];
    }

    // Bonus : détail du score (affiché à l'agriculteur pour expliquer le calcul)
    public static function detailAdaptabilite($solsAdaptes, $resistanceSecheresse, $typeSolParcelle)
    {
        $sols = is_array($solsAdaptes) ? $solsAdaptes : explode(',', $solsAdaptes);
        $pointsSol = in_array($typeSolParcelle, $sols, true) ? 60 : 15;
        $pointsSecheresse = (int) $resistanceSecheresse * 8;
        return ['sol' => $pointsSol, 'secheresse' => $pointsSecheresse, 'total' => min(100, $pointsSol + $pointsSecheresse)];
    }

    // Libellé et couleur du badge selon le score
    public static function libelleNiveau($score)
    {
        if ($score >= 75) {
            return ['Très adaptée', ''];
        }
        if ($score >= 50) {
            return ['Adaptée', 'badge-admin'];
        }
        return ['Peu adaptée', 'badge-terre'];
    }

    // Validation côté serveur. $idSemence : 0 pour un ajout, l'id pour une modification.
    public function validerSemence($semence, $idSemence = 0)
    {
        $erreurs = [];
        $nom = $semence->getNom();
        $variete = $semence->getVariete();
        if (mb_strlen($nom) < 2 || mb_strlen($nom) > 80) {
            $erreurs['nom'] = 'Le nom doit contenir entre 2 et 80 caractères.';
        }
        if (mb_strlen($variete) < 2 || mb_strlen($variete) > 80) {
            $erreurs['variete'] = 'La variété doit contenir entre 2 et 80 caractères.';
        }
        // Règle SE1 : le couple (nom, variété) est unique
        if (empty($erreurs)) {
            $db = config::getConnexion();
            $req = $db->prepare('SELECT COUNT(*) FROM semence WHERE nom = :nom AND variete = :variete AND id_semence <> :id');
            $req->execute(['nom' => $nom, 'variete' => $variete, 'id' => $idSemence]);
            if ($req->fetchColumn() > 0) {
                $erreurs['variete'] = 'Cette variété existe déjà dans le catalogue.';
            }
        }
        // Règle SE2 : listes fermées
        if (!in_array($semence->getTypeCulture(), self::TYPES, true)) {
            $erreurs['type_culture'] = 'Veuillez choisir un type de culture.';
        }
        $sols = $semence->getSolsAdaptes();
        if (empty($sols) || array_diff($sols, ParcelleC::TYPES_SOL)) {
            $erreurs['sols_adaptes'] = 'Cochez au moins un type de sol adapté.';
        }
        $res = $semence->getResistanceSecheresse();
        if (!ctype_digit((string) $res) || $res < 1 || $res > 5) {
            $erreurs['resistance_secheresse'] = 'La résistance à la sécheresse va de 1 à 5.';
        }
        if (mb_strlen($semence->getBesoinsTraitement()) > 255) {
            $erreurs['besoins_traitement'] = 'Les besoins en traitement ne doivent pas dépasser 255 caractères.';
        }
        if (mb_strlen($semence->getDescription()) > 500) {
            $erreurs['description'] = 'La description ne doit pas dépasser 500 caractères.';
        }
        return $erreurs;
    }
}
?>
