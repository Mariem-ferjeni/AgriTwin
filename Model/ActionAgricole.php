<?php
// Modèle (entité) : une action agricole décidée à la suite d'une observation (traitement, arrosage…).
class ActionAgricole
{
    private $id;
    private $nomAction;
    private $description;
    private $dateAction;         // AAAA-MM-JJ
    private $statut;             // planifiée, en cours, terminée
    private $idObservation;

    public function __construct($nomAction, $description, $dateAction, $statut, $idObservation)
    {
        $this->nomAction = $nomAction;
        $this->description = $description;
        $this->dateAction = $dateAction;
        $this->statut = $statut;
        $this->idObservation = $idObservation;
    }

    public function getId() { return $this->id; }
    public function getNomAction() { return $this->nomAction; }
    public function getDescription() { return $this->description; }
    public function getDateAction() { return $this->dateAction; }
    public function getStatut() { return $this->statut; }
    public function getIdObservation() { return $this->idObservation; }

    public function setId($id) { $this->id = $id; }
    public function setNomAction($nomAction) { $this->nomAction = $nomAction; }
    public function setDescription($description) { $this->description = $description; }
    public function setDateAction($dateAction) { $this->dateAction = $dateAction; }
    public function setStatut($statut) { $this->statut = $statut; }
    public function setIdObservation($idObservation) { $this->idObservation = $idObservation; }
}
?>
