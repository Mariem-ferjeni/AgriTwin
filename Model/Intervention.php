<?php
// Modèle (entité) : une intervention agricole faite (ou prévue) sur une parcelle.
class Intervention
{
    private $id;
    private $typeIntervention;   // labour, semis, irrigation, fertilisation, traitement, désherbage, taille, récolte
    private $dateIntervention;   // AAAA-MM-JJ
    private $statut;             // planifiée ou réalisée
    private $cout;               // en DT
    private $description;
    private $idParcelle;

    public function __construct($typeIntervention, $dateIntervention, $statut, $cout, $description, $idParcelle)
    {
        $this->typeIntervention = $typeIntervention;
        $this->dateIntervention = $dateIntervention;
        $this->statut = $statut;
        $this->cout = $cout;
        $this->description = $description;
        $this->idParcelle = $idParcelle;
    }

    public function getId() { return $this->id; }
    public function getTypeIntervention() { return $this->typeIntervention; }
    public function getDateIntervention() { return $this->dateIntervention; }
    public function getStatut() { return $this->statut; }
    public function getCout() { return $this->cout; }
    public function getDescription() { return $this->description; }
    public function getIdParcelle() { return $this->idParcelle; }

    public function setId($id) { $this->id = $id; }
    public function setTypeIntervention($typeIntervention) { $this->typeIntervention = $typeIntervention; }
    public function setDateIntervention($dateIntervention) { $this->dateIntervention = $dateIntervention; }
    public function setStatut($statut) { $this->statut = $statut; }
    public function setCout($cout) { $this->cout = $cout; }
    public function setDescription($description) { $this->description = $description; }
    public function setIdParcelle($idParcelle) { $this->idParcelle = $idParcelle; }
}
?>
