<?php
// READ (Back Office) : catégories de conseils + nombre de conseils (LEFT JOIN + GROUP BY)
require_once '../../session.php';
require_once '../../Controller/CategorieConseilC.php';
exigerAdmin();

$liste = (new CategorieConseilC())->listeCategories();

$titre = 'Catégories de conseils';
$pageActive = 'categoriesConseil';
require '../layout/back_haut.php';
?>
<div class="entete-section">
    <div>
        <h2>Catégories de conseils</h2>
        <p>Une catégorie qui contient des conseils ne peut pas être supprimée.</p>
    </div>
    <a class="bouton" href="formCategorieConseil.php"><?= icone('ajouter') ?> Ajouter une catégorie</a>
</div>

<div class="tableau">
<table>
    <tr><th>ID</th><th>Catégorie</th><th>Description</th><th>Conseils</th><th>Actions</th></tr>
    <?php if (empty($liste)): ?>
        <tr><td colspan="5" class="vide">Aucune catégorie.</td></tr>
    <?php endif; ?>
    <?php foreach ($liste as $k): ?>
        <tr>
            <td><?= $k['id_categorie_conseil'] ?></td>
            <td><strong><?= htmlspecialchars($k['nom']) ?></strong></td>
            <td><?= htmlspecialchars($k['description']) ?></td>
            <td class="nowrap"><a href="listeConseils.php?categorie=<?= $k['id_categorie_conseil'] ?>"><?= $k['nb_conseils'] ?> conseil(s)</a>
                <span class="sous-texte"><?= (int) $k['nb_publies'] ?> publié(s)</span></td>
            <td>
                <a class="action" href="formCategorieConseil.php?id=<?= $k['id_categorie_conseil'] ?>"><?= icone('modifier') ?> Modifier</a>
                <form method="POST" action="supprimerCategorieConseil.php" class="en-ligne" onsubmit="return confirm('Supprimer cette catégorie ?')">
                    <?= champCsrf() ?>
                    <input type="hidden" name="id" value="<?= $k['id_categorie_conseil'] ?>">
                    <button type="submit" class="action supprimer"><?= icone('supprimer') ?> Supprimer</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
</table>
</div>
<?php require '../layout/bas.php'; ?>
