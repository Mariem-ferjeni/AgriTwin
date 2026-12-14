<?php
// Modèle (entité) : une culture plantée sur une parcelle, à une date, sur une surface.
class Plantation
{
    private $id;
    private $datePlantation;   // AAAA-MM-JJ
    private $superficie;       // en hectares
    private $idParcelle;
    private $idCulture;

    public function __construct($datePlantation, $superficie, $idParcelle, $idCulture)
    {
        $this->datePlantation = $datePlantation;
        $this->superficie = $superficie;
        $this->idParcelle = $idParcelle;
        $this->idCulture = $idCulture;
    }

    public function getId() { return $this->id; }
    public function getDatePlantation() { return $this->datePlantation; }
    public function getSuperficie() { return $this->superficie; }
    public function getIdParcelle() { return $this->idParcelle; }
    public function getIdCulture() { return $this->idCulture; }

    public function setId($id) { $this->id = $id; }
    public function setDatePlantation($datePlantation) { $this->datePlantation = $datePlantation; }
    public function setSuperficie($superficie) { $this->superficie = $superficie; }
    public function setIdParcelle($idParcelle) { $this->idParcelle = $idParcelle; }
    public function setIdCulture($idCulture) { $this->idCulture = $idCulture; }
}
?>
