<?php
// Modèle (entité) : une catégorie de cultures (céréales, arbres fruitiers…).
class CategorieCulture
{
    private $id;
    private $nomCategorie;
    private $description;

    public function __construct($nomCategorie, $description)
    {
        $this->nomCategorie = $nomCategorie;
        $this->description = $description;
    }

    public function getId() { return $this->id; }
    public function getNomCategorie() { return $this->nomCategorie; }
    public function getDescription() { return $this->description; }

    public function setId($id) { $this->id = $id; }
    public function setNomCategorie($nomCategorie) { $this->nomCategorie = $nomCategorie; }
    public function setDescription($description) { $this->description = $description; }
}
?>
