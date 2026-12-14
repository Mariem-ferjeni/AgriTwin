
<?php
// Modèle (entité) : une simulation = une culture testée sur une parcelle avec des paramètres de saison.
class Simulation
{
    // Attributs privés : ils représentent les informations d'une simulation.
    private $id;
    private $nom;
    private $superficie;       // ha : superficie concernée par la simulation
    private $pluieMm;          // pluie attendue en millimètres
    private $temperature;      // température moyenne en degrés Celsius
    private $irrigationMm;     // quantité d'irrigation prévue en millimètres
    private $engraisKgHa;      // quantité d'engrais en kilogrammes par hectare
    private $variationPrix;    // évolution prévue du prix de vente en pourcentage
    private $idParcelle;       // identifiant de la parcelle concernée
    private $idCulture;        // identifiant de la culture testée

    // Constructeur : initialise une simulation avec les paramètres reçus.
    // L'identifiant n'est pas fourni ici, car il peut être généré par la base de données.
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

    // Getters : permettent de consulter les valeurs des attributs privés.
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

    // Setters : permettent de modifier les valeurs des attributs.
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
