<?php
// Modèle (entité) : une culture du catalogue, rattachée à une catégorie.
class Culture
{
    private $id;
    private $nom;
    private $typeCulture;   // annuelle, bisannuelle, pérenne
    private $variete;
    private $saison;
    private $dureeCycle;    // en jours
    private $description;
    private $idCategorie;

    public function __construct($nom, $typeCulture, $variete, $saison, $dureeCycle, $description, $idCategorie)
    {
        $this->nom = $nom;
        $this->typeCulture = $typeCulture;
        $this->variete = $variete;
        $this->saison = $saison;
        $this->dureeCycle = $dureeCycle;
        $this->description = $description;
        $this->idCategorie = $idCategorie;
    }

    public function getId() { return $this->id; }
    public function getNom() { return $this->nom; }
    public function getTypeCulture() { return $this->typeCulture; }
    public function getVariete() { return $this->variete; }
    public function getSaison() { return $this->saison; }
    public function getDureeCycle() { return $this->dureeCycle; }
    public function getDescription() { return $this->description; }
    public function getIdCategorie() { return $this->idCategorie; }

    public function setId($id) { $this->id = $id; }
    public function setNom($nom) { $this->nom = $nom; }
    public function setTypeCulture($typeCulture) { $this->typeCulture = $typeCulture; }
    public function setVariete($variete) { $this->variete = $variete; }
    public function setSaison($saison) { $this->saison = $saison; }
    public function setDureeCycle($dureeCycle) { $this->dureeCycle = $dureeCycle; }
    public function setDescription($description) { $this->description = $description; }
    public function setIdCategorie($idCategorie) { $this->idCategorie = $idCategorie; }
}
?>
