
<?php
// ============================================================
// CONTROLEUR DES RESULTATS DE SIMULATION
// Ce contrôleur assure la gestion des résultats :
// Ajouter, afficher, modifier, supprimer et comparer.
// Il applique également les règles métier du module 5.
// ============================================================

// Importation de la connexion à la base de données.
require_once __DIR__ . '/../config.php';

// Importation de la classe modèle ResultatSimulation.
// Elle représente un résultat de simulation.
require_once __DIR__ . '/../Model/ResultatSimulation.php';

// Importation du contrôleur des simulations.
// On l'utilise pour récupérer les paramètres et effectuer les calculs.
require_once __DIR__ . '/SimulationC.php';

class ResultatSimulationC
{
    // Requête SQL commune qui récupère toutes les informations
    // nécessaires pour afficher un résultat avec son contexte.
    //
    // Les JOIN permettent de relier les tables :
    // resultat_simulation -> simulation -> parcelle -> exploitation
    // -> utilisateur -> culture -> categorie_culture.
    //
    // Cela permet par exemple de connaître le nom de la parcelle,
    // le propriétaire, la culture et sa catégorie.
    const SELECT_COMPLET = 'SELECT r.*, s.nom AS simulation_nom, s.id_parcelle, s.id_culture,
                p.nom AS parcelle_nom, e.nom AS exploitation_nom, e.id_utilisateur,
                e.localisation AS exploitation_lieu, p.localisation AS parcelle_lieu, p.type_sol,
                u.nom AS proprietaire_nom, u.prenom AS proprietaire_prenom,
                c.nom AS culture_nom, c.variete, k.nom_categorie
            FROM resultat_simulation r
            JOIN simulation s   ON s.id_simulation = r.id_simulation
            JOIN parcelle p     ON p.id_parcelle = s.id_parcelle
            JOIN exploitation e ON e.id_exploitation = p.id_exploitation
            JOIN utilisateur u  ON u.id_utilisateur = e.id_utilisateur
            JOIN culture c      ON c.id_culture = s.id_culture
            JOIN categorie_culture k ON k.id_categorie = c.id_categorie';

    // ========================================================
    // READ : AFFICHER LA LISTE DES RESULTATS
    // ========================================================
    // $idUtilisateur : identifiant de l'agriculteur.
    // Si null, on ne filtre pas par propriétaire (cas administrateur).
    //
    // $idSimulation : permet de filtrer les résultats d'une simulation.
    // Si 0, on affiche les résultats de toutes les simulations.
    //
    // $risque : permet de filtrer selon le niveau de risque.
    // Si vide, tous les niveaux sont affichés.
    public function listeResultats($idUtilisateur = null, $idSimulation = 0, $risque = '')
    {
        // Récupération de la connexion à la base de données.
        $db = config::getConnexion();

        // On commence par la requête SQL commune.
        // WHERE 1 = 1 facilite l'ajout de conditions avec AND.
        $sql = self::SELECT_COMPLET . ' WHERE 1 = 1';

        // Tableau qui contiendra les valeurs des paramètres SQL.
        $params = [];

        // Si un identifiant utilisateur est fourni,
        // on affiche uniquement ses propres résultats.
        if ($idUtilisateur !== null) {
            $sql .= ' AND e.id_utilisateur = :uid';
            $params['uid'] = $idUtilisateur;
        }

        // Si un identifiant de simulation est fourni,
        // on filtre les résultats selon cette simulation.
        if ($idSimulation > 0) {
            $sql .= ' AND r.id_simulation = :sid';
            $params['sid'] = $idSimulation;
        }

        // On accepte uniquement les trois niveaux de risque prévus.
        if (in_array($risque, ['faible', 'moyen', 'élevé'], true)) {
            $sql .= ' AND r.risque = :risque';
            $params['risque'] = $risque;
        }

        // Tri des résultats du plus récent au plus ancien.
        $sql .= ' ORDER BY r.date_calcul DESC, r.id_resultat DESC';

        try {
            // Préparation de la requête SQL.
            $req = $db->prepare($sql);

            // Exécution avec les paramètres récupérés.
            // Les requêtes préparées protègent contre les injections SQL.
            $req->execute($params);

            // Récupération de tous les résultats sous forme de tableau.
            return $req->fetchAll();
        } catch (Exception $e) {
            // Affichage du message en cas d'erreur.
            die('Erreur : ' . $e->getMessage());
        }
    }

    // ========================================================
    // READ : RECUPERER UN SEUL RESULTAT
    // ========================================================
    // $id : identifiant du résultat recherché.
    // $idUtilisateur : si fourni, vérifie que le résultat appartient
    // à une simulation de cet utilisateur.
    public function getResultat($id, $idUtilisateur = null)
    {
        // Connexion à la base de données.
        $db = config::getConnexion();

        // Requête pour récupérer le résultat ayant cet identifiant.
        $sql = self::SELECT_COMPLET . ' WHERE r.id_resultat = :id';

        // Paramètre correspondant à l'identifiant du résultat.
        $params = ['id' => $id];

        // Vérification supplémentaire de la propriété du résultat.
        if ($idUtilisateur !== null) {
            $sql .= ' AND e.id_utilisateur = :uid';
            $params['uid'] = $idUtilisateur;
        }

        // Préparation et exécution de la requête.
        $req = $db->prepare($sql);
        $req->execute($params);

        // Retourne le résultat trouvé.
        // fetch() retourne false si aucun résultat ne correspond.
        return $req->fetch();
    }

    // ========================================================
    // CREATE : CALCULER ET AJOUTER UN RESULTAT
    // ========================================================
    // Règle R1 :
    // Le résultat est calculé côté serveur à partir des données
    // de la simulation enregistrée, et non à partir de valeurs
    // envoyées directement par un formulaire.
    //
    // $simulation contient les paramètres de la simulation
    // récupérés par le contrôleur SimulationC.
    public function calculerEtAjouter($simulation)
    {
        // Création d'un objet ResultatSimulation.
        // resumeParametres() prépare un résumé des paramètres utilisés.
        // calculerSimulation() effectue les calculs du résultat.
        $resultat = new ResultatSimulation(
            $simulation['id_simulation'],
            SimulationC::resumeParametres($simulation),
            SimulationC::calculerSimulation($simulation)
        );

        // Connexion à la base de données.
        $db = config::getConnexion();

        try {
            // Requête INSERT pour enregistrer le résultat calculé.
            // Les valeurs sont envoyées avec des paramètres nommés.
            // retenu est initialisé à 0 : le résultat n'est pas
            // automatiquement choisi comme résultat retenu.
            $req = $db->prepare('INSERT INTO resultat_simulation (id_simulation, parametres, rendement, production, eau_m3,
                                     cout, revenu, marge, risque, commentaire, retenu)
                                 VALUES (:sid, :param, :rendement, :production, :eau, :cout, :revenu, :marge, :risque, :comm, 0)');

            // Exécution de l'insertion avec les données de l'objet.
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

            // Retourne l'identifiant du résultat qui vient d'être ajouté.
            return $db->lastInsertId();
        } catch (Exception $e) {
            // Gestion des erreurs d'insertion.
            die('Erreur : ' . $e->getMessage());
        }
    }

    // ========================================================
    // UPDATE : MODIFIER UN RESULTAT
    // ========================================================
    // On peut modifier uniquement :
    // - Le commentaire du résultat.
    // - Son état : retenu ou non retenu.
    //
    // Règle R3 :
    // Un seul résultat peut être retenu pour une même simulation.
    public function modifierResultat($id, $idSimulation, $commentaire, $retenu)
    {
        // Connexion à la base de données.
        $db = config::getConnexion();

        try {
            // Si le résultat doit être retenu :
            if ($retenu) {

                // On commence par mettre tous les résultats
                // de cette simulation à 0 (non retenus).
                $req = $db->prepare('UPDATE resultat_simulation SET retenu = 0 WHERE id_simulation = :sid');
                $req->execute(['sid' => $idSimulation]);
            }

            // Ensuite, on modifie le commentaire et l'état
            // du résultat sélectionné.
            // 1 signifie retenu et 0 signifie non retenu.
            $req = $db->prepare('UPDATE resultat_simulation SET commentaire = :comm, retenu = :retenu WHERE id_resultat = :id');
            $req->execute(['comm' => $commentaire, 'retenu' => $retenu ? 1 : 0, 'id' => $id]);
        } catch (Exception $e) {
            // Gestion des erreurs de modification.
            die('Erreur : ' . $e->getMessage());
        }
    }

    // ========================================================
    // DELETE : SUPPRIMER UN RESULTAT
    // ========================================================
    // Règle R2 :
    // Une simulation doit toujours posséder au moins un résultat.
    //
    // Retourne :
    // true  : si la suppression a été effectuée.
    // false : si le résultat est le dernier de la simulation.
    public function supprimerResultat($id, $idSimulation)
    {
        // Connexion à la base de données.
        $db = config::getConnexion();

        // Comptage du nombre de résultats associés à cette simulation.
        $req = $db->prepare('SELECT COUNT(*) FROM resultat_simulation WHERE id_simulation = :sid');
        $req->execute(['sid' => $idSimulation]);

        // Si un seul résultat existe, on refuse sa suppression.
        if ($req->fetchColumn() <= 1) {
            return false;
        }

        // Si plusieurs résultats existent, on supprime celui demandé.
        $req = $db->prepare('DELETE FROM resultat_simulation WHERE id_resultat = :id');
        $req->execute(['id' => $id]);

        // Confirmation de la suppression.
        return true;
    }

    // ========================================================
    // VALIDATION : VERIFIER LE COMMENTAIRE
    // ========================================================
    // Règle R4 :
    // Le commentaire ne doit pas dépasser 255 caractères.
    //
    // La fonction retourne un tableau vide si aucune erreur
    // n'est détectée, sinon un tableau contenant les erreurs.
    public function validerCommentaire($commentaire)
    {
        // Tableau destiné à stocker les erreurs de validation.
        $erreurs = [];

        // Vérification de la longueur du commentaire.
        if (mb_strlen($commentaire) > 255) {
            $erreurs['commentaire'] = 'Le commentaire ne doit pas dépasser 255 caractères.';
        }

        // Retourne les erreurs trouvées.
        return $erreurs;
    }

    // ========================================================
    // COMPARAISON : SELECTIONNER DES RESULTATS A COMPARER
    // ========================================================
    // Règle R5 :
    // La comparaison concerne de 2 à 4 résultats.
    // Si un utilisateur est fourni, seuls ses résultats sont récupérés.
    //
    // $ids contient les identifiants des résultats sélectionnés.
    public function resultatsAComparer($ids, $idUtilisateur = null)
    {
        // Tableau qui contiendra les résultats valides.
        $liste = [];

        // array_map('intval', $ids) convertit les identifiants en entiers.
        // array_unique() élimine les identifiants en double.
        // foreach parcourt ensuite chaque identifiant.
        foreach (array_unique(array_map('intval', $ids)) as $id) {

            // Récupération du résultat avec vérification éventuelle
            // de son propriétaire.
            $r = $this->getResultat($id, $idUtilisateur);

            // On ajoute uniquement les résultats qui existent
            // et qui respectent le filtre utilisateur.
            if ($r) {
                $liste[] = $r;
            }
        }

        // Retourne la liste des résultats récupérés.
        return $liste;
    }
}
?>
