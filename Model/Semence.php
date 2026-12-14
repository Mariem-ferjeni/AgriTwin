<?php
// Modèle (entité) : une semence du catalogue (variété, type de culture, sols adaptés, besoins).
class Semence
{
    private $id;
    private $nom;
    private $variete;
    private $typeCulture;            // céréale, légume, légumineuse, fourrage
    private $solsAdaptes;            // tableau de types de sol (ex. ['argileux', 'limoneux'])
    private $resistanceSecheresse;   // de 1 à 5
    private $besoinsTraitement;
    private $description;

    public function __construct($nom, $variete, $typeCulture, $solsAdaptes, $resistanceSecheresse, $besoinsTraitement, $description)
    {
        $this->nom = $nom;
        $this->variete = $variete;
        $this->typeCulture = $typeCulture;
        $this->solsAdaptes = $solsAdaptes;
        $this->resistanceSecheresse = $resistanceSecheresse;
        $this->besoinsTraitement = $besoinsTraitement;
        $this->description = $description;
    }

    public function getId() { return $this->id; }
    public function getNom() { return $this->nom; }
    public function getVariete() { return $this->variete; }
    public function getTypeCulture() { return $this->typeCulture; }
    public function getSolsAdaptes() { return $this->solsAdaptes; }
    public function getResistanceSecheresse() { return $this->resistanceSecheresse; }
    public function getBesoinsTraitement() { return $this->besoinsTraitement; }
    public function getDescription() { return $this->description; }

    public function setId($id) { $this->id = $id; }
    public function setNom($nom) { $this->nom = $nom; }
    public function setVariete($variete) { $this->variete = $variete; }
    public function setTypeCulture($typeCulture) { $this->typeCulture = $typeCulture; }
    public function setSolsAdaptes($solsAdaptes) { $this->solsAdaptes = $solsAdaptes; }
    public function setResistanceSecheresse($resistanceSecheresse) { $this->resistanceSecheresse = $resistanceSecheresse; }
    public function setBesoinsTraitement($besoinsTraitement) { $this->besoinsTraitement = $besoinsTraitement; }
    public function setDescription($description) { $this->description = $description; }
}
?>
