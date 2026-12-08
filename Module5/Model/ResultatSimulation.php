<?php
// Modèle (entité) : un résultat = un calcul d'une simulation à une date.
// Les valeurs chiffrées sont calculées par le serveur (SimulationC::calculerValeurs) ;
// l'agriculteur ne peut modifier que son commentaire et le choix « retenu ».
class ResultatSimulation
{
    private $id;
    private $idSimulation;
    private $parametres;       // résumé des paramètres utilisés
    private $rendement;        // t/ha
    private $production;       // t
    private $eauM3;
    private $cout;
    private $revenu;
    private $marge;
    private $risque;           // faible, moyen, élevé
    private $commentaire;
    private $retenu;           // true / false

    public function __construct($idSimulation, $parametres, $valeurs, $commentaire = '', $retenu = false)
    {
        $this->idSimulation = $idSimulation;
        $this->parametres = $parametres;
        $this->rendement = $valeurs['rendement'];
        $this->production = $valeurs['production'];
        $this->eauM3 = $valeurs['eau_m3'];
        $this->cout = $valeurs['cout'];
        $this->revenu = $valeurs['revenu'];
        $this->marge = $valeurs['marge'];
        $this->risque = $valeurs['risque'];
        $this->commentaire = $commentaire;
        $this->retenu = $retenu;
    }

    public function getId() { return $this->id; }
    public function getIdSimulation() { return $this->idSimulation; }
    public function getParametres() { return $this->parametres; }
    public function getRendement() { return $this->rendement; }
    public function getProduction() { return $this->production; }
    public function getEauM3() { return $this->eauM3; }
    public function getCout() { return $this->cout; }
    public function getRevenu() { return $this->revenu; }
    public function getMarge() { return $this->marge; }
    public function getRisque() { return $this->risque; }
    public function getCommentaire() { return $this->commentaire; }
    public function getRetenu() { return $this->retenu; }

    public function setId($id) { $this->id = $id; }
    public function setCommentaire($commentaire) { $this->commentaire = $commentaire; }
    public function setRetenu($retenu) { $this->retenu = $retenu; }
}
?>
