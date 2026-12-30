<?php
// Modèle (entité) : une parcelle de terrain appartenant à une exploitation.
class Parcelle
{
    private $id;
    private $nom;
    private $superficie;
    private $localisation;
    private $typeSol;
    private $idExploitation;
    private $latitude;     // position GPS (facultative) pour la carte
    private $longitude;

    public function __construct($nom, $superficie, $localisation, $typeSol, $idExploitation, $latitude = null, $longitude = null)
    {
        $this->nom = $nom;
        $this->superficie = $superficie;
        $this->localisation = $localisation;
        $this->typeSol = $typeSol;
        $this->idExploitation = $idExploitation;
        $this->latitude = $latitude;
        $this->longitude = $longitude;
    }

    public function getId() { return $this->id; }
    public function getNom() { return $this->nom; }
    public function getSuperficie() { return $this->superficie; }
    public function getLocalisation() { return $this->localisation; }
    public function getTypeSol() { return $this->typeSol; }
    public function getIdExploitation() { return $this->idExploitation; }
    public function getLatitude() { return $this->latitude; }
    public function getLongitude() { return $this->longitude; }

    public function setId($id) { $this->id = $id; }
    public function setNom($nom) { $this->nom = $nom; }
    public function setSuperficie($superficie) { $this->superficie = $superficie; }
    public function setLocalisation($localisation) { $this->localisation = $localisation; }
    public function setTypeSol($typeSol) { $this->typeSol = $typeSol; }
    public function setIdExploitation($idExploitation) { $this->idExploitation = $idExploitation; }
    public function setLatitude($latitude) { $this->latitude = $latitude; }
    public function setLongitude($longitude) { $this->longitude = $longitude; }
}
?>
