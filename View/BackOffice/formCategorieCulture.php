<?php
// CREATE + UPDATE (Back Office) : sans ?id = ajout, avec ?id = modification
require_once '../../session.php';
require_once '../../Controller/CategorieCultureC.php';
exigerAdmin();

$kc = new CategorieCultureC();
$id = (int) ($_GET['id'] ?? 0);
$erreurs = [];
$cat = ['nom_categorie' => '', 'description' => ''];

if ($id > 0) {
    $cat = $kc->getCategorie($id);
    if (!$cat) {
        message('Catégorie introuvable.', 'erreur');
        header('Location: listeCategoriesCulture.php');
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    $categorie = new CategorieCulture(trim($_POST['nom_categorie'] ?? ''), trim($_POST['description'] ?? ''));
    $erreurs = $kc->validerCategorie($categorie, $id);

    if (empty($erreurs)) {
        if ($id > 0) {
            $kc->modifierCategorie($categorie, $id);
            message('Catégorie modifiée.');
        } else {
            $kc->ajouterCategorie($categorie);
            message('Catégorie ajoutée.');
        }
        header('Location: listeCategoriesCulture.php');
        exit;
    }
    $cat['nom_categorie'] = $categorie->getNomCategorie();
    $cat['description'] = $categorie->getDescription();
}

$titre = $id > 0 ? 'Modifier une catégorie' : 'Ajouter une catégorie';
$pageActive = 'categories';
require '../layout/back_haut.php';
?>
<div class="carte carte-form">
    <h2><?= $id > 0 ? 'Catégorie n°' . $id : 'Nouvelle catégorie' ?></h2>
    <form method="POST" novalidate onsubmit="return validerCategorieCulture(this)">
        <?= champCsrf() ?>
        <label for="nom_categorie">Nom de la catégorie</label>
        <input type="text" id="nom_categorie" name="nom_categorie" value="<?= htmlspecialchars($cat['nom_categorie']) ?>" placeholder="Ex. Céréales">
        <span class="erreur" id="erreur_nom_categorie"><?= $erreurs['nom_categorie'] ?? '' ?></span>

        <label for="description">Description (facultatif)</label>
        <textarea id="description" name="description"><?= htmlspecialchars($cat['description']) ?></textarea>
        <span class="erreur" id="erreur_description"><?= $erreurs['description'] ?? '' ?></span>

        <div class="actions-form">
            <a class="bouton bouton-clair" href="listeCategoriesCulture.php">Annuler</a>
            <button type="submit">Enregistrer</button>
        </div>
    </form>
</div>
<?php require '../layout/bas.php'; ?>
