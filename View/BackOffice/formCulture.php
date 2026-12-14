<?php
// CREATE + UPDATE (Back Office) : une culture du catalogue, rattachée à une catégorie
require_once '../../session.php';
require_once '../../Controller/CultureC.php';
require_once '../../Controller/CategorieCultureC.php';
exigerAdmin();

$cc = new CultureC();
$kc = new CategorieCultureC();
$categories = $kc->listeCategories();
$id = (int) ($_GET['id'] ?? 0);
$erreurs = [];
$cul = ['nom' => '', 'type_culture' => '', 'variete' => '', 'saison' => '', 'duree_cycle' => '',
        'description' => '', 'id_categorie' => (int) ($_GET['categorie'] ?? 0)];

if ($id > 0) {
    $cul = $cc->getCulture($id);
    if (!$cul) {
        message('Culture introuvable.', 'erreur');
        header('Location: listeCultures.php');
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    $culture = new Culture(
        trim($_POST['nom'] ?? ''),
        $_POST['type_culture'] ?? '',
        trim($_POST['variete'] ?? ''),
        $_POST['saison'] ?? '',
        trim($_POST['duree_cycle'] ?? ''),
        trim($_POST['description'] ?? ''),
        (int) ($_POST['id_categorie'] ?? 0)
    );
    $erreurs = $cc->validerCulture($culture, $id);

    if (empty($erreurs)) {
        if ($id > 0) {
            $cc->modifierCulture($culture, $id);
            message('Culture modifiée.');
        } else {
            $cc->ajouterCulture($culture);
            message('Culture ajoutée.');
        }
        header('Location: listeCultures.php');
        exit;
    }
    $cul['nom'] = $culture->getNom();
    $cul['type_culture'] = $culture->getTypeCulture();
    $cul['variete'] = $culture->getVariete();
    $cul['saison'] = $culture->getSaison();
    $cul['duree_cycle'] = $culture->getDureeCycle();
    $cul['description'] = $culture->getDescription();
    $cul['id_categorie'] = $culture->getIdCategorie();
}

$titre = $id > 0 ? 'Modifier une culture' : 'Ajouter une culture';
$pageActive = 'cultures';
require '../layout/back_haut.php';
?>
<div class="carte carte-form">
    <h2><?= $id > 0 ? 'Culture n°' . $id : 'Nouvelle culture' ?></h2>
    <form method="POST" novalidate onsubmit="return validerCulture(this)">
        <?= champCsrf() ?>

        <label for="id_categorie">Catégorie</label>
        <select id="id_categorie" name="id_categorie">
            <option value="">-- Choisir --</option>
            <?php foreach ($categories as $k): ?>
                <option value="<?= $k['id_categorie'] ?>" <?= $k['id_categorie'] == $cul['id_categorie'] ? 'selected' : '' ?>><?= htmlspecialchars($k['nom_categorie']) ?></option>
            <?php endforeach; ?>
        </select>
        <span class="erreur" id="erreur_id_categorie"><?= $erreurs['id_categorie'] ?? '' ?></span>

        <div class="ligne-form">
            <div>
                <label for="nom">Nom</label>
                <input type="text" id="nom" name="nom" value="<?= htmlspecialchars($cul['nom']) ?>" placeholder="Ex. Blé dur">
                <span class="erreur" id="erreur_nom"><?= $erreurs['nom'] ?? '' ?></span>
            </div>
            <div>
                <label for="variete">Variété</label>
                <input type="text" id="variete" name="variete" value="<?= htmlspecialchars($cul['variete']) ?>" placeholder="Ex. Karim">
                <span class="erreur" id="erreur_variete"><?= $erreurs['variete'] ?? '' ?></span>
            </div>
        </div>

        <div class="ligne-form">
            <div>
                <label for="type_culture">Type</label>
                <select id="type_culture" name="type_culture">
                    <option value="">-- Choisir --</option>
                    <?php foreach (CultureC::TYPES as $t): ?>
                        <option value="<?= $t ?>" <?= $t === $cul['type_culture'] ? 'selected' : '' ?>><?= ucfirst($t) ?></option>
                    <?php endforeach; ?>
                </select>
                <span class="erreur" id="erreur_type_culture"><?= $erreurs['type_culture'] ?? '' ?></span>
            </div>
            <div>
                <label for="saison">Saison de plantation</label>
                <select id="saison" name="saison">
                    <option value="">-- Choisir --</option>
                    <?php foreach (CultureC::SAISONS as $s): ?>
                        <option value="<?= htmlspecialchars($s) ?>" <?= $s === $cul['saison'] ? 'selected' : '' ?>><?= ucfirst(htmlspecialchars($s)) ?></option>
                    <?php endforeach; ?>
                </select>
                <span class="erreur" id="erreur_saison"><?= $erreurs['saison'] ?? '' ?></span>
            </div>
        </div>

        <label for="duree_cycle">Durée du cycle (jours, de la plantation à la récolte)</label>
        <input type="text" id="duree_cycle" name="duree_cycle" value="<?= htmlspecialchars($cul['duree_cycle']) ?>" placeholder="Ex. 210">
        <span class="erreur" id="erreur_duree_cycle"><?= $erreurs['duree_cycle'] ?? '' ?></span>

        <label for="description">Description (facultatif)</label>
        <textarea id="description" name="description"><?= htmlspecialchars($cul['description']) ?></textarea>
        <span class="erreur" id="erreur_description"><?= $erreurs['description'] ?? '' ?></span>

        <div class="actions-form">
            <a class="bouton bouton-clair" href="listeCultures.php">Annuler</a>
            <button type="submit">Enregistrer</button>
        </div>
    </form>
</div>
<?php require '../layout/bas.php'; ?>
