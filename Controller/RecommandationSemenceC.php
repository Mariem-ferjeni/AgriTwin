<?php
// Contrôleur des recommandations de semences (semence conseillée pour une parcelle) : CRUD + JOIN + règles métier.
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Model/RecommandationSemence.php';
require_once __DIR__ . '/SemenceC.php';

class RecommandationSemenceC
{
    const STATUTS = ['proposée', 'acceptée', 'refusée'];
    const SCORE_MIN_ACCEPTATION = 50;      // Règle RS4

    // Partie commune : recommandation + semence + parcelle + exploitation + propriétaire (4 JOIN)
    const SELECT_COMPLET = 'SELECT r.*, se.nom AS semence_nom, se.variete, se.type_culture, se.sols_adaptes,
                se.resistance_secheresse, se.besoins_traitement,
                p.nom AS parcelle_nom, p.type_sol, e.nom AS exploitation_nom, e.id_utilisateur,
                u.nom AS proprietaire_nom, u.prenom AS proprietaire_prenom
            FROM recommandation_semence r
            JOIN semence se     ON se.id_semence = r.id_semence
            JOIN parcelle p     ON p.id_parcelle = r.id_parcelle
            JOIN exploitation e ON e.id_exploitation = p.id_exploitation
            JOIN utilisateur u  ON u.id_utilisateur = e.id_utilisateur';

    // READ : recommandations. $idUtilisateur = null pour l'admin ; filtres parcelle, statut et semence.
    public function listeRecommandations($idUtilisateur = null, $idParcelle = 0, $statut = '', $idSemence = 0)
    {
        $db = config::getConnexion();
        $sql = self::SELECT_COMPLET . ' WHERE 1 = 1';
        $params = [];
        if ($idUtilisateur !== null) {
            $sql .= ' AND e.id_utilisateur = :uid';
            $params['uid'] = $idUtilisateur;
        }
        if ($idParcelle > 0) {
            $sql .= ' AND r.id_parcelle = :pid';
            $params['pid'] = $idParcelle;
        }
        if (in_array($statut, self::STATUTS, true)) {
            $sql .= ' AND r.statut = :statut';
            $params['statut'] = $statut;
        }
        if ($idSemence > 0) {
            $sql .= ' AND r.id_semence = :sid';
            $params['sid'] = $idSemence;
        }
        $sql .= ' ORDER BY p.nom, r.niveau_adaptabilite DESC';
        try {
            $req = $db->prepare($sql);
            $req->execute($params);
            return $req->fetchAll();
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // READ : une recommandation. Si $idUtilisateur est donné, la parcelle doit lui appartenir (sinon false).
    public function getRecommandation($id, $idUtilisateur = null)
    {
        $db = config::getConnexion();
        $sql = self::SELECT_COMPLET . ' WHERE r.id_recommandation = :id';
        $params = ['id' => $id];
        if ($idUtilisateur !== null) {
            $sql .= ' AND e.id_utilisateur = :uid';
            $params['uid'] = $idUtilisateur;
        }
        $req = $db->prepare($sql);
        $req->execute($params);
        return $req->fetch();
    }

    // Classement de TOUTES les semences pour une parcelle (score calculé), avec l'id de la recommandation si elle existe déjà
    public function classementPourParcelle($parcelle)
    {
        $db = config::getConnexion();
        $req = $db->prepare('SELECT se.*, r.id_recommandation, r.statut
                             FROM semence se
                             LEFT JOIN recommandation_semence r ON r.id_semence = se.id_semence AND r.id_parcelle = :pid');
        $req->execute(['pid' => $parcelle['id_parcelle']]);
        $liste = $req->fetchAll();
        foreach ($liste as $i => $se) {
            $liste[$i]['detail'] = SemenceC::detailAdaptabilite($se['sols_adaptes'], $se['resistance_secheresse'], $parcelle['type_sol']);
            $liste[$i]['score'] = $liste[$i]['detail']['total'];
        }
        usort($liste, fn($a, $b) => $b['score'] <=> $a['score']);      // les plus adaptées d'abord
        return $liste;
    }

    // Règle RS3 : le niveau d'adaptabilité est toujours calculé par le serveur (semence + sol de la parcelle)
    public function calculerNiveau($recommandation)
    {
        $db = config::getConnexion();
        $req = $db->prepare('SELECT se.sols_adaptes, se.resistance_secheresse, p.type_sol
                             FROM semence se, parcelle p WHERE se.id_semence = :sid AND p.id_parcelle = :pid');
        $req->execute(['sid' => $recommandation->getIdSemence(), 'pid' => $recommandation->getIdParcelle()]);
        $ligne = $req->fetch();
        $recommandation->setNiveauAdaptabilite(
            SemenceC::niveauAdaptabilite($ligne['sols_adaptes'], $ligne['resistance_secheresse'], $ligne['type_sol']));
        return $recommandation;
    }

    // CREATE
    public function ajouterRecommandation($recommandation)
    {
        $this->calculerNiveau($recommandation);
        $db = config::getConnexion();
        try {
            $req = $db->prepare('INSERT INTO recommandation_semence (date_recommandation, niveau_adaptabilite, statut, commentaire,
                                     id_parcelle, id_semence)
                                 VALUES (CURDATE(), :niveau, :statut, :comm, :pid, :sid)');
            $req->execute($this->valeurs($recommandation));
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // UPDATE (le niveau est recalculé si la parcelle ou la semence a changé)
    public function modifierRecommandation($recommandation, $id)
    {
        $this->calculerNiveau($recommandation);
        $db = config::getConnexion();
        try {
            $req = $db->prepare('UPDATE recommandation_semence SET niveau_adaptabilite = :niveau, statut = :statut,
                                     commentaire = :comm, id_parcelle = :pid, id_semence = :sid
                                 WHERE id_recommandation = :id');
            $req->execute($this->valeurs($recommandation) + ['id' => $id]);
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    private function valeurs($recommandation)
    {
        return [
            'niveau' => $recommandation->getNiveauAdaptabilite(),
            'statut' => $recommandation->getStatut(),
            'comm'   => $recommandation->getCommentaire(),
            'pid'    => $recommandation->getIdParcelle(),
            'sid'    => $recommandation->getIdSemence()
        ];
    }

    // DELETE
    public function supprimerRecommandation($id)
    {
        $db = config::getConnexion();
        try {
            $req = $db->prepare('DELETE FROM recommandation_semence WHERE id_recommandation = :id');
            $req->execute(['id' => $id]);
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // Recalcule les niveaux après la modification d'une semence (ses sols ou sa résistance ont pu changer)
    public function recalculerSemence($idSemence)
    {
        $db = config::getConnexion();
        $req = $db->prepare('SELECT * FROM recommandation_semence WHERE id_semence = :sid');
        $req->execute(['sid' => $idSemence]);
        foreach ($req->fetchAll() as $r) {
            $reco = new RecommandationSemence($r['id_parcelle'], $r['id_semence'], $r['statut'], $r['commentaire']);
            $this->modifierRecommandation($reco, $r['id_recommandation']);
        }
    }

    // Validation + règles métier. $idRecommandation : 0 = ajout ; $idUtilisateur : agriculteur connecté ou null (admin).
    public function validerRecommandation($recommandation, $idRecommandation = 0, $idUtilisateur = null)
    {
        $erreurs = [];
        $db = config::getConnexion();

        if (!in_array($recommandation->getStatut(), self::STATUTS, true)) {
            $erreurs['statut'] = 'Veuillez choisir un statut.';
        }
        if (mb_strlen($recommandation->getCommentaire()) > 255) {
            $erreurs['commentaire'] = 'Le commentaire ne doit pas dépasser 255 caractères.';
        }

        $req = $db->prepare('SELECT * FROM semence WHERE id_semence = :id');
        $req->execute(['id' => $recommandation->getIdSemence()]);
        $semence = $req->fetch();
        if (!$semence) {
            $erreurs['id_semence'] = 'Veuillez choisir une semence du catalogue.';
        }

        // Règle RS1 : la parcelle doit exister (et appartenir à l'agriculteur connecté)
        $sql = 'SELECT p.* FROM parcelle p JOIN exploitation e ON e.id_exploitation = p.id_exploitation WHERE p.id_parcelle = :pid';
        $params = ['pid' => $recommandation->getIdParcelle()];
        if ($idUtilisateur !== null) {
            $sql .= ' AND e.id_utilisateur = :uid';
            $params['uid'] = $idUtilisateur;
        }
        $req = $db->prepare($sql);
        $req->execute($params);
        $parcelle = $req->fetch();
        if (!$parcelle) {
            $erreurs['id_parcelle'] = 'Veuillez choisir une de vos parcelles.';
        }
        if (!$semence || !$parcelle) {
            return $erreurs;
        }

        // Règle RS2 : une même semence n'est recommandée qu'une fois par parcelle
        $req = $db->prepare('SELECT COUNT(*) FROM recommandation_semence WHERE id_parcelle = :pid AND id_semence = :sid
                             AND id_recommandation <> :id');
        $req->execute(['pid' => $parcelle['id_parcelle'], 'sid' => $semence['id_semence'], 'id' => $idRecommandation]);
        if ($req->fetchColumn() > 0) {
            $erreurs['id_semence'] = 'Cette semence est déjà recommandée pour cette parcelle.';
        }

        // Règle RS4 : on ne peut pas accepter une semence peu adaptée (score < 50)
        $score = SemenceC::niveauAdaptabilite($semence['sols_adaptes'], $semence['resistance_secheresse'], $parcelle['type_sol']);
        if ($recommandation->getStatut() === 'acceptée' && $score < self::SCORE_MIN_ACCEPTATION) {
            $erreurs['statut'] = 'Impossible d\'accepter une semence peu adaptée (' . $score . '/100) : le sol '
                . $parcelle['type_sol'] . ' ne lui convient pas.';
        }
        return $erreurs;
    }
}
?>
