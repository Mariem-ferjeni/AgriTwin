<?php
// Contrôleur des parcelles : CRUD + validation + règles métier. Utilisé par le Front Office et le Back Office.
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Model/Parcelle.php';

class ParcelleC
{
    // Types de sol autorisés (utilisés dans les listes déroulantes et dans la validation)
    const TYPES_SOL = ['argileux', 'sableux', 'limoneux', 'calcaire', 'humifère'];

    // READ : liste des parcelles avec leur exploitation et leur propriétaire (JOIN),
    // + le nombre d'interventions de chaque parcelle (sous-requête).
    // $idUtilisateur = null pour l'admin (toutes), sinon seulement les parcelles de cet agriculteur.
    // Filtres facultatifs : texte recherché, exploitation, type de sol.
    public function listeParcelles($idUtilisateur = null, $recherche = '', $idExploitation = 0, $typeSol = '')
    {
        $db = config::getConnexion();
        $sql = 'SELECT p.*, e.nom AS exploitation_nom, u.nom AS proprietaire_nom, u.prenom AS proprietaire_prenom,
                       (SELECT COUNT(*) FROM intervention i WHERE i.id_parcelle = p.id_parcelle) AS nb_interventions
                FROM parcelle p
                JOIN exploitation e ON e.id_exploitation = p.id_exploitation
                JOIN utilisateur u ON u.id_utilisateur = e.id_utilisateur
                WHERE (p.nom LIKE :r1 OR p.localisation LIKE :r2)';
        $params = ['r1' => '%' . $recherche . '%', 'r2' => '%' . $recherche . '%'];
        if ($idUtilisateur !== null) {
            $sql .= ' AND e.id_utilisateur = :uid';
            $params['uid'] = $idUtilisateur;
        }
        if ($idExploitation > 0) {
            $sql .= ' AND p.id_exploitation = :eid';
            $params['eid'] = $idExploitation;
        }
        if ($typeSol !== '') {
            $sql .= ' AND p.type_sol = :sol';
            $params['sol'] = $typeSol;
        }
        $sql .= ' ORDER BY e.nom, p.nom';
        try {
            $req = $db->prepare($sql);
            $req->execute($params);
            return $req->fetchAll();
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // READ : une parcelle (+ son exploitation). Si $idUtilisateur est donné, elle doit lui appartenir (sinon false).
    public function getParcelle($id, $idUtilisateur = null)
    {
        $db = config::getConnexion();
        $sql = 'SELECT p.*, e.nom AS exploitation_nom, e.superficie_totale, e.id_utilisateur,
                       u.nom AS proprietaire_nom, u.prenom AS proprietaire_prenom
                FROM parcelle p
                JOIN exploitation e ON e.id_exploitation = p.id_exploitation
                JOIN utilisateur u ON u.id_utilisateur = e.id_utilisateur
                WHERE p.id_parcelle = :id';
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
    public function ajouterParcelle($parcelle)
    {
        $db = config::getConnexion();
        try {
            $req = $db->prepare('INSERT INTO parcelle (nom, superficie, localisation, type_sol, id_exploitation, latitude, longitude)
                                 VALUES (:nom, :sup, :loc, :sol, :eid, :lat, :lng)');
            $req->execute([
                'nom' => $parcelle->getNom(),
                'sup' => $parcelle->getSuperficie(),
                'loc' => $parcelle->getLocalisation(),
                'sol' => $parcelle->getTypeSol(),
                'eid' => $parcelle->getIdExploitation(),
                'lat' => $parcelle->getLatitude(),
                'lng' => $parcelle->getLongitude()
            ]);
            return $db->lastInsertId();
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // UPDATE
    public function modifierParcelle($parcelle, $id)
    {
        $db = config::getConnexion();
        try {
            $req = $db->prepare('UPDATE parcelle SET nom = :nom, superficie = :sup, localisation = :loc,
                                 type_sol = :sol, id_exploitation = :eid, latitude = :lat, longitude = :lng
                                 WHERE id_parcelle = :id');
            $req->execute([
                'nom' => $parcelle->getNom(),
                'sup' => $parcelle->getSuperficie(),
                'loc' => $parcelle->getLocalisation(),
                'sol' => $parcelle->getTypeSol(),
                'eid' => $parcelle->getIdExploitation(),
                'lat' => $parcelle->getLatitude(),
                'lng' => $parcelle->getLongitude(),
                'id'  => $id
            ]);
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // DELETE (les interventions, plantations et simulations de la parcelle sont supprimées en cascade par MySQL : ON DELETE CASCADE)
    public function supprimerParcelle($id)
    {
        $db = config::getConnexion();
        try {
            $req = $db->prepare('DELETE FROM parcelle WHERE id_parcelle = :id');
            $req->execute(['id' => $id]);
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // Somme des superficies des parcelles d'une exploitation (sans compter la parcelle $idParcelleExclue,
    // utile pendant une modification pour ne pas compter deux fois la parcelle modifiée).
    public function superficieUtilisee($idExploitation, $idParcelleExclue = 0)
    {
        $db = config::getConnexion();
        $req = $db->prepare('SELECT COALESCE(SUM(superficie), 0) FROM parcelle
                             WHERE id_exploitation = :eid AND id_parcelle <> :pid');
        $req->execute(['eid' => $idExploitation, 'pid' => $idParcelleExclue]);
        return (float) $req->fetchColumn();
    }

    // Exploitations avec leur surface occupée par des parcelles (LEFT JOIN : même celles sans parcelle).
    // Sert à afficher les barres de progression et à remplir la liste déroulante "Exploitation".
    public function occupationExploitations($idUtilisateur = null)
    {
        $db = config::getConnexion();
        $sql = 'SELECT e.id_exploitation, e.nom, e.superficie_totale,
                       u.nom AS proprietaire_nom, u.prenom AS proprietaire_prenom,
                       COUNT(p.id_parcelle) AS nb_parcelles,
                       COALESCE(SUM(p.superficie), 0) AS superficie_utilisee
                FROM exploitation e
                JOIN utilisateur u ON u.id_utilisateur = e.id_utilisateur
                LEFT JOIN parcelle p ON p.id_exploitation = e.id_exploitation';
        $params = [];
        if ($idUtilisateur !== null) {
            $sql .= ' WHERE e.id_utilisateur = :uid';
            $params['uid'] = $idUtilisateur;
        }
        $sql .= ' GROUP BY e.id_exploitation ORDER BY e.nom';
        $req = $db->prepare($sql);
        $req->execute($params);
        return $req->fetchAll();
    }

    // Validation côté serveur + règles métier. Renvoie ['champ' => 'message'] ; tableau vide = valide.
    // $idParcelle : 0 pour un ajout, l'id pour une modification.
    // $idUtilisateur : id de l'agriculteur connecté (Front Office) ou null (admin).
    public function validerParcelle($parcelle, $idParcelle = 0, $idUtilisateur = null)
    {
        $erreurs = [];
        $nom = $parcelle->getNom();
        $sup = $parcelle->getSuperficie();
        $db = config::getConnexion();

        if (mb_strlen($nom) < 2 || mb_strlen($nom) > 100) {
            $erreurs['nom'] = 'Le nom doit contenir entre 2 et 100 caractères.';
        }
        if (mb_strlen($parcelle->getLocalisation()) < 2 || mb_strlen($parcelle->getLocalisation()) > 150) {
            $erreurs['localisation'] = 'La localisation doit contenir entre 2 et 150 caractères.';
        }
        // Règle 3 : superficie strictement positive, type de sol dans la liste
        if (!is_numeric($sup) || $sup <= 0) {
            $erreurs['superficie'] = 'La superficie doit être un nombre positif (en hectares).';
        }
        if (!in_array($parcelle->getTypeSol(), self::TYPES_SOL)) {
            $erreurs['type_sol'] = 'Veuillez choisir un type de sol de la liste.';
        }

        // Règle 5 (carte) : position facultative, mais latitude ET longitude ensemble, et en Tunisie
        $lat = $parcelle->getLatitude();
        $lng = $parcelle->getLongitude();
        if (($lat === null) !== ($lng === null)) {
            $erreurs['latitude'] = 'Indiquez la latitude et la longitude, ou aucune des deux.';
        } elseif ($lat !== null && (!is_numeric($lat) || !is_numeric($lng) || $lat < 30 || $lat > 38 || $lng < 7 || $lng > 12)) {
            $erreurs['latitude'] = 'La position doit se trouver en Tunisie : cliquez sur la carte.';
        }

        // Règle 1 : l'exploitation doit exister (et appartenir à l'agriculteur connecté dans le Front Office)
        $sql = 'SELECT * FROM exploitation WHERE id_exploitation = :eid';
        $params = ['eid' => $parcelle->getIdExploitation()];
        if ($idUtilisateur !== null) {
            $sql .= ' AND id_utilisateur = :uid';
            $params['uid'] = $idUtilisateur;
        }
        $req = $db->prepare($sql);
        $req->execute($params);
        $exploitation = $req->fetch();
        if (!$exploitation) {
            $erreurs['id_exploitation'] = 'Veuillez choisir une de vos exploitations.';
            return $erreurs;    // impossible de vérifier les règles suivantes sans exploitation
        }

        // Règle 4 : nom unique dans une même exploitation
        $req = $db->prepare('SELECT COUNT(*) FROM parcelle WHERE id_exploitation = :eid AND nom = :nom AND id_parcelle <> :pid');
        $req->execute(['eid' => $parcelle->getIdExploitation(), 'nom' => $nom, 'pid' => $idParcelle]);
        if ($req->fetchColumn() > 0) {
            $erreurs['nom'] = 'Une parcelle porte déjà ce nom dans cette exploitation.';
        }

        // Règle 2 : la somme des parcelles ne doit pas dépasser la superficie totale de l'exploitation
        if (is_numeric($sup) && $sup > 0) {
            $disponible = $exploitation['superficie_totale'] - $this->superficieUtilisee($parcelle->getIdExploitation(), $idParcelle);
            if ($sup > $disponible) {
                $erreurs['superficie'] = 'Surface insuffisante : il reste ' . number_format($disponible, 2, ',', ' ')
                    . ' ha libres dans « ' . $exploitation['nom'] . ' ».';
            }
            // [Module 4] En modification : la parcelle ne peut pas devenir plus petite que sa surface plantée
            if ($idParcelle > 0 && !isset($erreurs['superficie'])) {
                $req = $db->prepare('SELECT COALESCE(SUM(superficie), 0) FROM plantation WHERE id_parcelle = :id');
                $req->execute(['id' => $idParcelle]);
                $plantee = (float) $req->fetchColumn();
                if ($sup < $plantee) {
                    $erreurs['superficie'] = 'Impossible : ' . number_format($plantee, 2, ',', ' ') . ' ha sont déjà plantés sur cette parcelle.';
                }
            }
        }
        return $erreurs;
    }
}
?>
