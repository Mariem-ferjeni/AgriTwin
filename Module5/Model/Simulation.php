<?php
// Modèle (entité) : une simulation = une culture testée sur une parcelle avec des paramètres de saison.
class Simulation
{
    private $id;
    private $nom;
    private $superficie;       // ha
    private $pluieMm;          // pluie attendue (mm)
    private $temperature;      // température moyenne (°C)
    private $irrigationMm;     // irrigation prévue (mm)
    private $engraisKgHa;      // engrais (kg/ha)
    private $variationPrix;    // évolution du prix de vente (%)
    private $idParcelle;
    private $idCulture;

    public function __construct($nom, $superficie, $pluieMm, $temperature, $irrigationMm, $engraisKgHa, $variationPrix, $idParcelle, $idCulture)
    {
        $this->nom = $nom;
        $this->superficie = $superficie;
        $this->pluieMm = $pluieMm;
        $this->temperature = $temperature;
        $this->irrigationMm = $irrigationMm;
        $this->engraisKgHa = $engraisKgHa;
        $this->variationPrix = $variationPrix;
        $this->idParcelle = $idParcelle;
        $this->idCulture = $idCulture;
    }

    public function getId() { return $this->id; }
    public function getNom() { return $this->nom; }
    public function getSuperficie() { return $this->superficie; }
    public function getPluieMm() { return $this->pluieMm; }
    public function getTemperature() { return $this->temperature; }
    public function getIrrigationMm() { return $this->irrigationMm; }
    public function getEngraisKgHa() { return $this->engraisKgHa; }
    public function getVariationPrix() { return $this->variationPrix; }
    public function getIdParcelle() { return $this->idParcelle; }
    public function getIdCulture() { return $this->idCulture; }

    public function setId($id) { $this->id = $id; }
    public function setNom($nom) { $this->nom = $nom; }
    public function setSuperficie($superficie) { $this->superficie = $superficie; }
    public function setPluieMm($pluieMm) { $this->pluieMm = $pluieMm; }
    public function setTemperature($temperature) { $this->temperature = $temperature; }
    public function setIrrigationMm($irrigationMm) { $this->irrigationMm = $irrigationMm; }
    public function setEngraisKgHa($engraisKgHa) { $this->engraisKgHa = $engraisKgHa; }
    public function setVariationPrix($variationPrix) { $this->variationPrix = $variationPrix; }
    public function setIdParcelle($idParcelle) { $this->idParcelle = $idParcelle; }
    public function setIdCulture($idCulture) { $this->idCulture = $idCulture; }
}
?>
