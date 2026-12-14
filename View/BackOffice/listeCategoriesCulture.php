<?php
// READ (Back Office) : catégories de cultures + nombre de cultures dans chacune
require_once '../../session.php';
require_once '../../Controller/CategorieCultureC.php';
exigerAdmin();

$kc = new CategorieCultureC();
$liste = $kc->listeCategories();

$titre = 'Catégories';
$pageActive = 'categories';
require '../layout/back_haut.php';
?>
<div class="entete-section">
    <div>
        <h2>Catégories de cultures</h2>
        <p>Une catégorie qui contient encore des cultures ne peut pas être supprimée.</p>
    </div>
    <a class="bouton" href="formCategorieCulture.php"><?= icone('ajouter') ?> Ajouter une catégorie</a>
</div>

<div class="tableau">
<table>
    <tr><th>ID</th><th>Catégorie</th><th>Description</th><th>Cultures</th><th>Actions</th></tr>
    <?php if (empty($liste)): ?>
        <tr><td colspan="5" class="vide">Aucune catégorie.</td></tr>
    <?php endif; ?>
    <?php foreach ($liste as $k): ?>
        <tr>
            <td><?= $k['id_categorie'] ?></td>
            <td><strong><?= htmlspecialchars($k['nom_categorie']) ?></strong></td>
            <td><?= htmlspecialchars($k['description']) ?></td>
            <td><a href="listeCultures.php?categorie=<?= $k['id_categorie'] ?>"><?= $k['nb_cultures'] ?> culture(s)</a></td>
            <td>
                <a class="action" href="formCategorieCulture.php?id=<?= $k['id_categorie'] ?>"><?= icone('modifier') ?> Modifier</a>
                <form method="POST" action="supprimerCategorieCulture.php" class="en-ligne" onsubmit="return confirm('Supprimer cette catégorie ?')">
                    <?= champCsrf() ?>
                    <input type="hidden" name="id" value="<?= $k['id_categorie'] ?>">
                    <button type="submit" class="action supprimer"><?= icone('supprimer') ?> Supprimer</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
</table>
</div>
<?php require '../layout/bas.php'; ?>
