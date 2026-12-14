<?php
// Modèle (entité) : une semence recommandée pour une parcelle, avec son niveau d'adaptabilité.
class RecommandationSemence
{
    private $id;
    private $idParcelle;
    private $idSemence;
    private $niveauAdaptabilite;   // de 0 à 100 (calculé par le serveur)
    private $statut;               // proposée, acceptée, refusée
    private $commentaire;

    public function __construct($idParcelle, $idSemence, $statut, $commentaire)
    {
        $this->idParcelle = $idParcelle;
        $this->idSemence = $idSemence;
        $this->statut = $statut;
        $this->commentaire = $commentaire;
    }

    public function getId() { return $this->id; }
    public function getIdParcelle() { return $this->idParcelle; }
    public function getIdSemence() { return $this->idSemence; }
    public function getNiveauAdaptabilite() { return $this->niveauAdaptabilite; }
    public function getStatut() { return $this->statut; }
    public function getCommentaire() { return $this->commentaire; }

    public function setId($id) { $this->id = $id; }
    public function setIdParcelle($idParcelle) { $this->idParcelle = $idParcelle; }
    public function setIdSemence($idSemence) { $this->idSemence = $idSemence; }
    public function setNiveauAdaptabilite($niveau) { $this->niveauAdaptabilite = $niveau; }
    public function setStatut($statut) { $this->statut = $statut; }
    public function setCommentaire($commentaire) { $this->commentaire = $commentaire; }
}
?>
