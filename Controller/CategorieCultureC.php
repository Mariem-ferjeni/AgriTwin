<?php
// Contrôleur des catégories de cultures : CRUD + validation (gérées par l'administrateur).
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Model/CategorieCulture.php';

class CategorieCultureC
{
    // READ : toutes les catégories avec le nombre de cultures de chacune (LEFT JOIN + GROUP BY)
    public function listeCategories()
    {
        $db = config::getConnexion();
        try {
            $liste = $db->query('SELECT k.*, COUNT(c.id_culture) AS nb_cultures
                                 FROM categorie_culture k
                                 LEFT JOIN culture c ON c.id_categorie = k.id_categorie
                                 GROUP BY k.id_categorie
                                 ORDER BY k.nom_categorie');
            return $liste->fetchAll();
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    public function getCategorie($id)
    {
        $db = config::getConnexion();
        $req = $db->prepare('SELECT * FROM categorie_culture WHERE id_categorie = :id');
        $req->execute(['id' => $id]);
        return $req->fetch();
    }

    // CREATE
    public function ajouterCategorie($categorie)
    {
        $db = config::getConnexion();
        try {
            $req = $db->prepare('INSERT INTO categorie_culture (nom_categorie, description) VALUES (:nom, :descr)');
            $req->execute(['nom' => $categorie->getNomCategorie(), 'descr' => $categorie->getDescription()]);
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // UPDATE
    public function modifierCategorie($categorie, $id)
    {
        $db = config::getConnexion();
        try {
            $req = $db->prepare('UPDATE categorie_culture SET nom_categorie = :nom, description = :descr WHERE id_categorie = :id');
            $req->execute(['nom' => $categorie->getNomCategorie(), 'descr' => $categorie->getDescription(), 'id' => $id]);
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // DELETE — Règle CA2 : refusé si la catégorie contient encore des cultures.
    // Renvoie true si la suppression a été faite, false sinon.
    public function supprimerCategorie($id)
    {
        $db = config::getConnexion();
        $req = $db->prepare('SELECT COUNT(*) FROM culture WHERE id_categorie = :id');
        $req->execute(['id' => $id]);
        if ($req->fetchColumn() > 0) {
            return false;
        }
        $req = $db->prepare('DELETE FROM categorie_culture WHERE id_categorie = :id');
        $req->execute(['id' => $id]);
        return true;
    }

    // Validation côté serveur. $idCategorie : 0 pour un ajout, l'id pour une modification.
    public function validerCategorie($categorie, $idCategorie = 0)
    {
        $erreurs = [];
        $nom = $categorie->getNomCategorie();
        if (mb_strlen($nom) < 2 || mb_strlen($nom) > 60) {
            $erreurs['nom_categorie'] = 'Le nom doit contenir entre 2 et 60 caractères.';
        } else {
            // Règle CA1 : nom de catégorie unique
            $db = config::getConnexion();
            $req = $db->prepare('SELECT COUNT(*) FROM categorie_culture WHERE nom_categorie = :nom AND id_categorie <> :id');
            $req->execute(['nom' => $nom, 'id' => $idCategorie]);
            if ($req->fetchColumn() > 0) {
                $erreurs['nom_categorie'] = 'Cette catégorie existe déjà.';
            }
        }
        if (mb_strlen($categorie->getDescription()) > 255) {
            $erreurs['description'] = 'La description ne doit pas dépasser 255 caractères.';
        }
        return $erreurs;
    }
}
?>
