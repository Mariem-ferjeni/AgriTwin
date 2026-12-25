<?php
// Modèle (entité) : un message de la messagerie entre un agriculteur et l'administration.
// Une conversation = tous les messages qui ont le même idUtilisateur (l'agriculteur).
class Message
{
    private $id;
    private $idUtilisateur;      // agriculteur à qui appartient la conversation
    private $idExpediteur;       // auteur du message : cet agriculteur ou un administrateur
    private $contenu;
    private $dateEnvoi;          // remplie par MySQL
    private $lu;                 // 0 = non lu, 1 = lu par le destinataire

    public function __construct($idUtilisateur, $idExpediteur, $contenu)
    {
        $this->idUtilisateur = $idUtilisateur;
        $this->idExpediteur = $idExpediteur;
        $this->contenu = $contenu;
        $this->lu = 0;
    }

    public function getId() { return $this->id; }
    public function getIdUtilisateur() { return $this->idUtilisateur; }
    public function getIdExpediteur() { return $this->idExpediteur; }
    public function getContenu() { return $this->contenu; }
    public function getDateEnvoi() { return $this->dateEnvoi; }
    public function getLu() { return $this->lu; }

    public function setId($id) { $this->id = $id; }
    public function setIdUtilisateur($idUtilisateur) { $this->idUtilisateur = $idUtilisateur; }
    public function setIdExpediteur($idExpediteur) { $this->idExpediteur = $idExpediteur; }
    public function setContenu($contenu) { $this->contenu = $contenu; }
    public function setDateEnvoi($dateEnvoi) { $this->dateEnvoi = $dateEnvoi; }
    public function setLu($lu) { $this->lu = $lu; }
}
?>
