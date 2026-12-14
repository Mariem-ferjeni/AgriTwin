<?php
// Contrôleur des cultures (catalogue) : CRUD + JOIN catégorie + validation.
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Model/Culture.php';

class CultureC
{
    // Valeurs autorisées (listes déroulantes + validation)
    const TYPES = ['annuelle', 'bisannuelle', 'pérenne'];
    const SAISONS = ['hiver', 'printemps', 'été', 'automne', "toute l'année"];

    // READ : cultures avec le nom de leur catégorie (JOIN) et le nombre de plantations (sous-requête).
    // Filtres facultatifs : texte recherché, catégorie, saison.
    public function listeCultures($recherche = '', $idCategorie = 0, $saison = '')
    {
        $db = config::getConnexion();
        $sql = 'SELECT c.*, k.nom_categorie,
                       (SELECT COUNT(*) FROM plantation p WHERE p.id_culture = c.id_culture) AS nb_plantations
                FROM culture c
                JOIN categorie_culture k ON k.id_categorie = c.id_categorie
                WHERE (c.nom LIKE :r1 OR c.variete LIKE :r2)';
        $params = ['r1' => '%' . $recherche . '%', 'r2' => '%' . $recherche . '%'];
        if ($idCategorie > 0) {
            $sql .= ' AND c.id_categorie = :cat';
            $params['cat'] = $idCategorie;
        }
        if ($saison !== '') {
            $sql .= ' AND c.saison = :saison';
            $params['saison'] = $saison;
        }
        $sql .= ' ORDER BY k.nom_categorie, c.nom';
        try {
            $req = $db->prepare($sql);
            $req->execute($params);
            return $req->fetchAll();
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    public function getCulture($id)
    {
        $db = config::getConnexion();
        $req = $db->prepare('SELECT c.*, k.nom_categorie FROM culture c
                             JOIN categorie_culture k ON k.id_categorie = c.id_categorie WHERE c.id_culture = :id');
        $req->execute(['id' => $id]);
        return $req->fetch();
    }

    // CREATE
    public function ajouterCulture($culture)
    {
        $db = config::getConnexion();
        try {
            $req = $db->prepare('INSERT INTO culture (nom, type_culture, variete, saison, duree_cycle, description, id_categorie)
                                 VALUES (:nom, :type, :variete, :saison, :duree, :descr, :cat)');
            $req->execute($this->valeurs($culture));
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // UPDATE
    public function modifierCulture($culture, $id)
    {
        $db = config::getConnexion();
        try {
            $req = $db->prepare('UPDATE culture SET nom = :nom, type_culture = :type, variete = :variete, saison = :saison,
                                 duree_cycle = :duree, description = :descr, id_categorie = :cat WHERE id_culture = :id');
            $valeurs = $this->valeurs($culture);
            $valeurs['id'] = $id;
            $req->execute($valeurs);
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // Tableau des paramètres communs à l'INSERT et à l'UPDATE
    private function valeurs($culture)
    {
        return [
            'nom'     => $culture->getNom(),
            'type'    => $culture->getTypeCulture(),
            'variete' => $culture->getVariete(),
            'saison'  => $culture->getSaison(),
            'duree'   => $culture->getDureeCycle(),
            'descr'   => $culture->getDescription(),
            'cat'     => $culture->getIdCategorie()
        ];
    }

    // DELETE — Règle CU3 : refusé si la culture est encore plantée sur une parcelle
    // ou utilisée dans une simulation (Module 5).
    public function supprimerCulture($id)
    {
        $db = config::getConnexion();
        $req = $db->prepare('SELECT (SELECT COUNT(*) FROM plantation WHERE id_culture = :id1)
                                  + (SELECT COUNT(*) FROM simulation WHERE id_culture = :id2)');
        $req->execute(['id1' => $id, 'id2' => $id]);
        if ($req->fetchColumn() > 0) {
            return false;
        }
        $req = $db->prepare('DELETE FROM culture WHERE id_culture = :id');
        $req->execute(['id' => $id]);
        return true;
    }

    // Validation côté serveur. $idCulture : 0 pour un ajout, l'id pour une modification.
    public function validerCulture($culture, $idCulture = 0)
    {
        $erreurs = [];
        $nom = $culture->getNom();
        $variete = $culture->getVariete();
        $duree = $culture->getDureeCycle();

        if (mb_strlen($nom) < 2 || mb_strlen($nom) > 80) {
            $erreurs['nom'] = 'Le nom doit contenir entre 2 et 80 caractères.';
        }
        if (mb_strlen($variete) < 2 || mb_strlen($variete) > 80) {
            $erreurs['variete'] = 'La variété doit contenir entre 2 et 80 caractères.';
        }
        // Règle CU2 : type et saison choisis dans les listes, durée du cycle réaliste
        if (!in_array($culture->getTypeCulture(), self::TYPES)) {
            $erreurs['type_culture'] = 'Veuillez choisir un type de la liste.';
        }
        if (!in_array($culture->getSaison(), self::SAISONS)) {
            $erreurs['saison'] = 'Veuillez choisir une saison de la liste.';
        }
        if (!ctype_digit((string) $duree) || $duree < 1 || $duree > 3650) {
            $erreurs['duree_cycle'] = 'La durée du cycle doit être un nombre entier de jours (1 à 3650).';
        }
        if (mb_strlen($culture->getDescription()) > 500) {
            $erreurs['description'] = 'La description ne doit pas dépasser 500 caractères.';
        }

        $db = config::getConnexion();
        // La catégorie doit exister
        $req = $db->prepare('SELECT COUNT(*) FROM categorie_culture WHERE id_categorie = :id');
        $req->execute(['id' => $culture->getIdCategorie()]);
        if ($req->fetchColumn() == 0) {
            $erreurs['id_categorie'] = 'Veuillez choisir une catégorie.';
        }
        // Règle CU1 : le couple (nom, variété) est unique
        $req = $db->prepare('SELECT COUNT(*) FROM culture WHERE nom = :nom AND variete = :variete AND id_culture <> :id');
        $req->execute(['nom' => $nom, 'variete' => $variete, 'id' => $idCulture]);
        if ($req->fetchColumn() > 0) {
            $erreurs['variete'] = 'Cette variété existe déjà pour cette culture.';
        }
        return $erreurs;
    }
}
?>
