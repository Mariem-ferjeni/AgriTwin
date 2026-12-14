<?php
// CREATE + UPDATE (Back Office) : sans ?id = ajout, avec ?id = modification
require_once '../../session.php';
require_once '../../Controller/CategorieConseilC.php';
exigerAdmin();

$kc = new CategorieConseilC();
$id = (int) ($_GET['id'] ?? 0);
$erreurs = [];
$cat = ['nom' => '', 'description' => ''];

if ($id > 0) {
    $cat = $kc->getCategorie($id);
    if (!$cat) {
        message('Catégorie introuvable.', 'erreur');
        header('Location: listeCategoriesConseil.php');
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    $categorie = new CategorieConseil(trim($_POST['nom'] ?? ''), trim($_POST['description'] ?? ''));
    $erreurs = $kc->validerCategorie($categorie, $id);

    if (empty($erreurs)) {
        if ($id > 0) {
            $kc->modifierCategorie($categorie, $id);
            message('Catégorie modifiée.');
        } else {
            $kc->ajouterCategorie($categorie);
            message('Catégorie ajoutée.');
        }
        header('Location: listeCategoriesConseil.php');
        exit;
    }
    $cat['nom'] = $categorie->getNom();
    $cat['description'] = $categorie->getDescription();
}

$titre = $id > 0 ? 'Modifier une catégorie de conseils' : 'Ajouter une catégorie de conseils';
$pageActive = 'categoriesConseil';
require '../layout/back_haut.php';
?>
<div class="carte carte-form">
    <h2><?= $id > 0 ? 'Catégorie n°' . $id : 'Nouvelle catégorie' ?></h2>
    <form method="POST" novalidate onsubmit="return validerCategorieConseil(this)">
        <?= champCsrf() ?>
        <label for="nom">Nom de la catégorie</label>
        <input type="text" id="nom" name="nom" value="<?= htmlspecialchars($cat['nom']) ?>" placeholder="Ex. Irrigation">
        <span class="erreur" id="erreur_nom"><?= $erreurs['nom'] ?? '' ?></span>

        <label for="description">Description (facultatif)</label>
        <textarea id="description" name="description"><?= htmlspecialchars($cat['description']) ?></textarea>
        <span class="erreur" id="erreur_description"><?= $erreurs['description'] ?? '' ?></span>

        <div class="actions-form">
            <a class="bouton bouton-clair" href="listeCategoriesConseil.php">Annuler</a>
            <button type="submit">Enregistrer</button>
        </div>
    </form>
</div>
<?php require '../layout/bas.php'; ?>
