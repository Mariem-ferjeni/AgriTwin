<?php
// Contrôleur des catégories de conseils (gérées par l'administrateur) : CRUD + validation.
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Model/CategorieConseil.php';

class CategorieConseilC
{
    // READ : catégories avec le nombre de conseils publiés et le total (LEFT JOIN + GROUP BY)
    public function listeCategories()
    {
        $db = config::getConnexion();
        try {
            $req = $db->query("SELECT k.*, COUNT(c.id_conseil) AS nb_conseils,
                                      SUM(c.statut = 'publié') AS nb_publies
                               FROM categorie_conseil k
                               LEFT JOIN conseil_agricole c ON c.id_categorie_conseil = k.id_categorie_conseil
                               GROUP BY k.id_categorie_conseil
                               ORDER BY k.nom");
            return $req->fetchAll();
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    public function getCategorie($id)
    {
        $db = config::getConnexion();
        $req = $db->prepare('SELECT * FROM categorie_conseil WHERE id_categorie_conseil = :id');
        $req->execute(['id' => $id]);
        return $req->fetch();
    }

    // CREATE
    public function ajouterCategorie($categorie)
    {
        $db = config::getConnexion();
        try {
            $req = $db->prepare('INSERT INTO categorie_conseil (nom, description) VALUES (:nom, :descr)');
            $req->execute(['nom' => $categorie->getNom(), 'descr' => $categorie->getDescription()]);
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // UPDATE
    public function modifierCategorie($categorie, $id)
    {
        $db = config::getConnexion();
        try {
            $req = $db->prepare('UPDATE categorie_conseil SET nom = :nom, description = :descr WHERE id_categorie_conseil = :id');
            $req->execute(['nom' => $categorie->getNom(), 'descr' => $categorie->getDescription(), 'id' => $id]);
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // DELETE — Règle CC2 : refusé si la catégorie contient encore des conseils
    public function supprimerCategorie($id)
    {
        $db = config::getConnexion();
        $req = $db->prepare('SELECT COUNT(*) FROM conseil_agricole WHERE id_categorie_conseil = :id');
        $req->execute(['id' => $id]);
        if ($req->fetchColumn() > 0) {
            return false;
        }
        $req = $db->prepare('DELETE FROM categorie_conseil WHERE id_categorie_conseil = :id');
        $req->execute(['id' => $id]);
        return true;
    }

    // Règle CC1 : nom de 3 à 60 caractères et unique
    public function validerCategorie($categorie, $idCategorie = 0)
    {
        $erreurs = [];
        $nom = $categorie->getNom();
        if (mb_strlen($nom) < 3 || mb_strlen($nom) > 60) {
            $erreurs['nom'] = 'Le nom doit contenir entre 3 et 60 caractères.';
        } else {
            $db = config::getConnexion();
            $req = $db->prepare('SELECT COUNT(*) FROM categorie_conseil WHERE nom = :nom AND id_categorie_conseil <> :id');
            $req->execute(['nom' => $nom, 'id' => $idCategorie]);
            if ($req->fetchColumn() > 0) {
                $erreurs['nom'] = 'Cette catégorie existe déjà.';
            }
        }
        if (mb_strlen($categorie->getDescription()) > 255) {
            $erreurs['description'] = 'La description ne doit pas dépasser 255 caractères.';
        }
        return $erreurs;
    }
}
?>
