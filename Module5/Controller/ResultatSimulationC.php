<?php
// Contrôleur des résultats de simulation : CRUD + JOIN + règles métier.
//  - Create : le serveur calcule un résultat à partir des paramètres de la simulation (jamais depuis un formulaire)
//  - Read   : historique d'une simulation, liste complète (admin), comparaison
//  - Update : seulement le commentaire et le choix « retenu »
//  - Delete : refusé s'il s'agit du dernier résultat de la simulation
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Model/ResultatSimulation.php';
require_once __DIR__ . '/SimulationC.php';

class ResultatSimulationC
{
    // Partie commune : résultat + simulation + parcelle + exploitation + propriétaire + culture + catégorie (6 JOIN)
    const SELECT_COMPLET = 'SELECT r.*, s.nom AS simulation_nom, s.id_parcelle, s.id_culture,
                p.nom AS parcelle_nom, e.nom AS exploitation_nom, e.id_utilisateur,
                u.nom AS proprietaire_nom, u.prenom AS proprietaire_prenom,
                c.nom AS culture_nom, c.variete, k.nom_categorie
            FROM resultat_simulation r
            JOIN simulation s   ON s.id_simulation = r.id_simulation
            JOIN parcelle p     ON p.id_parcelle = s.id_parcelle
            JOIN exploitation e ON e.id_exploitation = p.id_exploitation
            JOIN utilisateur u  ON u.id_utilisateur = e.id_utilisateur
            JOIN culture c      ON c.id_culture = s.id_culture
            JOIN categorie_culture k ON k.id_categorie = c.id_categorie';

    // READ : résultats. $idUtilisateur = null pour l'admin ; $idSimulation = 0 pour toutes les simulations ;
    // $risque = '' pour tous les niveaux.
    public function listeResultats($idUtilisateur = null, $idSimulation = 0, $risque = '')
    {
        $db = config::getConnexion();
        $sql = self::SELECT_COMPLET . ' WHERE 1 = 1';
        $params = [];
        if ($idUtilisateur !== null) {
            $sql .= ' AND e.id_utilisateur = :uid';
            $params['uid'] = $idUtilisateur;
        }
        if ($idSimulation > 0) {
            $sql .= ' AND r.id_simulation = :sid';
            $params['sid'] = $idSimulation;
        }
        if (in_array($risque, ['faible', 'moyen', 'élevé'], true)) {
            $sql .= ' AND r.risque = :risque';
            $params['risque'] = $risque;
        }
        $sql .= ' ORDER BY r.date_calcul DESC, r.id_resultat DESC';
        try {
            $req = $db->prepare($sql);
            $req->execute($params);
            return $req->fetchAll();
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // READ : un résultat. Si $idUtilisateur est donné, il doit appartenir à une de ses simulations (sinon false).
    public function getResultat($id, $idUtilisateur = null)
    {
        $db = config::getConnexion();
        $sql = self::SELECT_COMPLET . ' WHERE r.id_resultat = :id';
        $params = ['id' => $id];
        if ($idUtilisateur !== null) {
            $sql .= ' AND e.id_utilisateur = :uid';
            $params['uid'] = $idUtilisateur;
        }
        $req = $db->prepare($sql);
        $req->execute($params);
        return $req->fetch();
    }

    // CREATE — Règle R1 : le résultat est calculé par le serveur à partir de la simulation enregistrée.
    // $simulation : ligne renvoyée par SimulationC::getSimulation (contient la catégorie de la culture).
    public function calculerEtAjouter($simulation)
    {
        $resultat = new ResultatSimulation(
            $simulation['id_simulation'],
            SimulationC::resumeParametres($simulation),
            SimulationC::calculerSimulation($simulation)
        );
        $db = config::getConnexion();
        try {
            $req = $db->prepare('INSERT INTO resultat_simulation (id_simulation, parametres, rendement, production, eau_m3,
                                     cout, revenu, marge, risque, commentaire, retenu)
                                 VALUES (:sid, :param, :rendement, :production, :eau, :cout, :revenu, :marge, :risque, :comm, 0)');
            $req->execute([
                'sid'        => $resultat->getIdSimulation(),
                'param'      => $resultat->getParametres(),
                'rendement'  => $resultat->getRendement(),
                'production' => $resultat->getProduction(),
                'eau'        => $resultat->getEauM3(),
                'cout'       => $resultat->getCout(),
                'revenu'     => $resultat->getRevenu(),
                'marge'      => $resultat->getMarge(),
                'risque'     => $resultat->getRisque(),
                'comm'       => $resultat->getCommentaire()
            ]);
            return $db->lastInsertId();
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // UPDATE — seulement le commentaire et le choix « retenu ».
    // Règle R3 : un seul résultat retenu par simulation (les autres sont « dé-retenus »).
    public function modifierResultat($id, $idSimulation, $commentaire, $retenu)
    {
        $db = config::getConnexion();
        try {
            if ($retenu) {
                $req = $db->prepare('UPDATE resultat_simulation SET retenu = 0 WHERE id_simulation = :sid');
                $req->execute(['sid' => $idSimulation]);
            }
            $req = $db->prepare('UPDATE resultat_simulation SET commentaire = :comm, retenu = :retenu WHERE id_resultat = :id');
            $req->execute(['comm' => $commentaire, 'retenu' => $retenu ? 1 : 0, 'id' => $id]);
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // DELETE — Règle R2 : une simulation garde toujours au moins un résultat.
    // Renvoie true si la suppression a été faite, false sinon.
    public function supprimerResultat($id, $idSimulation)
    {
        $db = config::getConnexion();
        $req = $db->prepare('SELECT COUNT(*) FROM resultat_simulation WHERE id_simulation = :sid');
        $req->execute(['sid' => $idSimulation]);
        if ($req->fetchColumn() <= 1) {
            return false;
        }
        $req = $db->prepare('DELETE FROM resultat_simulation WHERE id_resultat = :id');
        $req->execute(['id' => $id]);
        return true;
    }

    // Validation du commentaire (Règle R4)
    public function validerCommentaire($commentaire)
    {
        $erreurs = [];
        if (mb_strlen($commentaire) > 255) {
            $erreurs['commentaire'] = 'Le commentaire ne doit pas dépasser 255 caractères.';
        }
        return $erreurs;
    }

    // Comparaison — Règle R5 : de 2 à 4 résultats, seulement ceux de l'agriculteur s'il est donné
    public function resultatsAComparer($ids, $idUtilisateur = null)
    {
        $liste = [];
        foreach (array_unique(array_map('intval', $ids)) as $id) {
            $r = $this->getResultat($id, $idUtilisateur);
            if ($r) {
                $liste[] = $r;
            }
        }
        return $liste;
    }
}
?>
