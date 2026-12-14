
<?php
// ============================================================
// MODELE : RESULTAT DE SIMULATION
// ============================================================
// Cette classe représente un résultat obtenu après l'exécution
// d'une simulation agricole.
//
// Elle contient les informations calculées : rendement,
// production, consommation d'eau, coût, revenu, marge et risque.
//
// Les calculs sont effectués côté serveur par SimulationC.
// L'agriculteur peut uniquement modifier le commentaire
// et le choix du résultat retenu.

// Déclaration de la classe ResultatSimulation.
class ResultatSimulation
{
    // ========================================================
    // 1. ATTRIBUTS PRIVES
    // ========================================================
    // Les attributs sont private : ils ne peuvent pas être
    // modifiés directement depuis l'extérieur de la classe.
    // On utilise les getters pour les lire et les setters
    // pour modifier les attributs autorisés.

    private $id;                // Identifiant unique du résultat dans la base de données.
    private $idSimulation;      // Identifiant de la simulation à laquelle appartient le résultat.
    private $parametres;        // Résumé des paramètres utilisés pour effectuer le calcul.
    private $rendement;         // Rendement agricole en tonnes par hectare (t/ha).
    private $production;        // Quantité totale produite en tonnes.
    private $eauM3;             // Quantité d'eau utilisée en mètres cubes (m³).
    private $cout;              // Coût total de production en DT.
    private $revenu;            // Revenu estimé de la production en DT.
    private $marge;             // Marge financière : revenu moins coût.
    private $risque;            // Niveau de risque : faible, moyen ou élevé.
    private $commentaire;       // Commentaire ajouté par l'agriculteur.
    private $retenu;            // Indique si ce résultat est sélectionné (true) ou non (false).

    // ========================================================
    // 2. CONSTRUCTEUR
    // ========================================================
    // Le constructeur est exécuté automatiquement lors de
    // la création d'un nouvel objet ResultatSimulation.
    //
    // Paramètres reçus :
    // $idSimulation : identifiant de la simulation.
    // $parametres   : résumé des paramètres utilisés.
    // $valeurs      : tableau contenant les résultats calculés.
    // $commentaire  : commentaire facultatif (vide par défaut).
    // $retenu       : état du résultat (false par défaut).
    //
    // Les valeurs calculées sont récupérées depuis le tableau
    // retourné par SimulationC::calculerValeurs().
    public function __construct($idSimulation, $parametres, $valeurs, $commentaire = '', $retenu = false)
    {
        // Association des paramètres reçus aux attributs de l'objet.
        $this->idSimulation = $idSimulation;
        $this->parametres = $parametres;

        // Récupération des données calculées dans le tableau $valeurs.
        // Chaque clé correspond à une information du résultat.
        $this->rendement = $valeurs['rendement'];
        $this->production = $valeurs['production'];
        $this->eauM3 = $valeurs['eau_m3'];
        $this->cout = $valeurs['cout'];
        $this->revenu = $valeurs['revenu'];
        $this->marge = $valeurs['marge'];
        $this->risque = $valeurs['risque'];

        // Initialisation du commentaire et de l'état du résultat.
        $this->commentaire = $commentaire;
        $this->retenu = $retenu;
    }

    // ========================================================
    // 3. GETTERS : RECUPERER LES ATTRIBUTS
    // ========================================================
    // Les getters permettent de lire les attributs privés
    // depuis les autres classes, notamment le contrôleur.
    //
    // getId() retourne l'identifiant du résultat.
    public function getId() { return $this->id; }

    // Retourne l'identifiant de la simulation associée.
    public function getIdSimulation() { return $this->idSimulation; }

    // Retourne le résumé des paramètres utilisés.
    public function getParametres() { return $this->parametres; }

    // Retourne le rendement agricole calculé.
    public function getRendement() { return $this->rendement; }

    // Retourne la production totale calculée.
    public function getProduction() { return $this->production; }

    // Retourne la quantité d'eau utilisée en m³.
    public function getEauM3() { return $this->eauM3; }

    // Retourne le coût total.
    public function getCout() { return $this->cout; }

    // Retourne le revenu estimé.
    public function getRevenu() { return $this->revenu; }

    // Retourne la marge (revenu - coût).
    public function getMarge() { return $this->marge; }

    // Retourne le niveau de risque.
    public function getRisque() { return $this->risque; }

    // Retourne le commentaire associé au résultat.
    public function getCommentaire() { return $this->commentaire; }

    // Retourne l'état du résultat : retenu ou non retenu.
    public function getRetenu() { return $this->retenu; }

    // ========================================================
    // 4. SETTERS : MODIFIER CERTAINS ATTRIBUTS
    // ========================================================
    // Les setters permettent de modifier les attributs privés.
    // Dans ce modèle, seuls trois attributs disposent d'un setter :
    // l'identifiant, le commentaire et l'état retenu.

    // Définit l'identifiant du résultat.
    // Par exemple, après sa création dans la base de données.
    public function setId($id) { $this->id = $id; }

    // Modifie le commentaire du résultat.
    public function setCommentaire($commentaire) { $this->commentaire = $commentaire; }

    // Modifie l'état du résultat :
    // true = résultat retenu ; false = résultat non retenu.
    public function setRetenu($retenu) { $this->retenu = $retenu; }
}
?>
