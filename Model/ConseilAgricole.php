<?php
// Modèle (entité) : un conseil agricole écrit par un utilisateur (admin ou agriculteur) dans une catégorie.
class ConseilAgricole
{
    private $id;
    private $titre;
    private $contenu;
    private $typeCulture;          // « Toutes cultures » ou une catégorie de culture (Céréales, Maraîchage…)
    private $saison;               // printemps, été, automne, hiver, toute l'année
    private $statut;               // en attente, publié, refusé
    private $idCategorieConseil;
    private $idUtilisateur;        // auteur

    public function __construct($titre, $contenu, $typeCulture, $saison, $statut, $idCategorieConseil, $idUtilisateur)
    {
        $this->titre = $titre;
        $this->contenu = $contenu;
        $this->typeCulture = $typeCulture;
        $this->saison = $saison;
        $this->statut = $statut;
        $this->idCategorieConseil = $idCategorieConseil;
        $this->idUtilisateur = $idUtilisateur;
    }

    public function getId() { return $this->id; }
    public function getTitre() { return $this->titre; }
    public function getContenu() { return $this->contenu; }
    public function getTypeCulture() { return $this->typeCulture; }
    public function getSaison() { return $this->saison; }
    public function getStatut() { return $this->statut; }
    public function getIdCategorieConseil() { return $this->idCategorieConseil; }
    public function getIdUtilisateur() { return $this->idUtilisateur; }

    public function setId($id) { $this->id = $id; }
    public function setTitre($titre) { $this->titre = $titre; }
    public function setContenu($contenu) { $this->contenu = $contenu; }
    public function setTypeCulture($typeCulture) { $this->typeCulture = $typeCulture; }
    public function setSaison($saison) { $this->saison = $saison; }
    public function setStatut($statut) { $this->statut = $statut; }
    public function setIdCategorieConseil($id) { $this->idCategorieConseil = $id; }
    public function setIdUtilisateur($idUtilisateur) { $this->idUtilisateur = $idUtilisateur; }
}
?>
