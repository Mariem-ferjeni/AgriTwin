<?php
// Modèle (entité) : une observation notée dans le journal de bord d'une parcelle (maladie, sécheresse…).
class Observation
{
    private $id;
    private $titre;
    private $typeObservation;    // maladie, sécheresse, croissance, sol, ravageurs, irrigation, autre
    private $gravite;            // faible, moyenne, élevée
    private $description;
    private $dateObservation;    // AAAA-MM-JJ
    private $photo;              // nom du fichier (facultatif)
    private $idParcelle;

    public function __construct($titre, $typeObservation, $gravite, $description, $dateObservation, $idParcelle, $photo = null)
    {
        $this->titre = $titre;
        $this->typeObservation = $typeObservation;
        $this->gravite = $gravite;
        $this->description = $description;
        $this->dateObservation = $dateObservation;
        $this->idParcelle = $idParcelle;
        $this->photo = $photo;
    }

    public function getId() { return $this->id; }
    public function getTitre() { return $this->titre; }
    public function getTypeObservation() { return $this->typeObservation; }
    public function getGravite() { return $this->gravite; }
    public function getDescription() { return $this->description; }
    public function getDateObservation() { return $this->dateObservation; }
    public function getPhoto() { return $this->photo; }
    public function getIdParcelle() { return $this->idParcelle; }

    public function setId($id) { $this->id = $id; }
    public function setTitre($titre) { $this->titre = $titre; }
    public function setTypeObservation($type) { $this->typeObservation = $type; }
    public function setGravite($gravite) { $this->gravite = $gravite; }
    public function setDescription($description) { $this->description = $description; }
    public function setDateObservation($date) { $this->dateObservation = $date; }
    public function setPhoto($photo) { $this->photo = $photo; }
    public function setIdParcelle($idParcelle) { $this->idParcelle = $idParcelle; }
}
?>
