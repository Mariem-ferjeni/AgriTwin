<?php
// READ (Back Office) : catalogue des cultures avec leur catégorie (JOIN) + filtres
require_once '../../session.php';
require_once '../../Controller/CultureC.php';
require_once '../../Controller/CategorieCultureC.php';
exigerAdmin();

$cc = new CultureC();
$kc = new CategorieCultureC();
$recherche = trim($_GET['recherche'] ?? '');
$filtreCategorie = (int) ($_GET['categorie'] ?? 0);
$filtreSaison = $_GET['saison'] ?? '';
$liste = $cc->listeCultures($recherche, $filtreCategorie, $filtreSaison);
$categories = $kc->listeCategories();

$titre = 'Cultures';
$pageActive = 'cultures';
require '../layout/back_haut.php';
?>
<div class="entete-section">
    <div>
        <h2>Catalogue des cultures</h2>
        <p>Les agriculteurs choisissent dans ce catalogue ce qu'ils plantent sur leurs parcelles.</p>
    </div>
    <a class="bouton" href="formCulture.php"><?= icone('ajouter') ?> Ajouter une culture</a>
</div>

<div class="stats">
    <div class="stat"><div class="stat-icone"><?= icone('culture') ?></div>
        <div><strong><?= count($liste) ?></strong><span>Cultures</span></div></div>
    <div class="stat"><div class="stat-icone"><?= icone('categorie') ?></div>
        <div><strong><?= count($categories) ?></strong><span>Catégories</span></div></div>
</div>

<form class="filtres" method="GET">
    <div class="champ-recherche">
        <?= icone('chercher') ?>
        <input type="text" name="recherche" value="<?= htmlspecialchars($recherche) ?>" placeholder="Rechercher une culture ou une variété…">
    </div>
    <select name="categorie">
        <option value="0">Toutes les catégories</option>
        <?php foreach ($categories as $k): ?>
            <option value="<?= $k['id_categorie'] ?>" <?= $k['id_categorie'] == $filtreCategorie ? 'selected' : '' ?>><?= htmlspecialchars($k['nom_categorie']) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="saison">
        <option value="">Toutes les saisons</option>
        <?php foreach (CultureC::SAISONS as $s): ?>
            <option value="<?= htmlspecialchars($s) ?>" <?= $s === $filtreSaison ? 'selected' : '' ?>><?= ucfirst(htmlspecialchars($s)) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit">Filtrer</button>
    <?php if ($recherche !== '' || $filtreCategorie > 0 || $filtreSaison !== ''): ?>
        <a class="action" href="listeCultures.php">Effacer</a>
    <?php endif; ?>
</form>

<div class="tableau">
<table>
    <tr><th>ID</th><th>Culture</th><th>Catégorie</th><th>Type</th><th>Saison</th><th>Cycle</th><th>Plantations</th><th>Actions</th></tr>
    <?php if (empty($liste)): ?>
        <tr><td colspan="8" class="vide">Aucune culture trouvée.</td></tr>
    <?php endif; ?>
    <?php foreach ($liste as $c): ?>
        <tr>
            <td><?= $c['id_culture'] ?></td>
            <td><img class="vignette" src="<?= imageCulture($c['nom']) ?>" alt=""><strong><?= htmlspecialchars($c['nom']) ?></strong>
                <span class="sous-texte">variété <?= htmlspecialchars($c['variete']) ?></span></td>
            <td><span class="badge"><?= htmlspecialchars($c['nom_categorie']) ?></span></td>
            <td><?= htmlspecialchars($c['type_culture']) ?></td>
            <td><?= htmlspecialchars($c['saison']) ?></td>
            <td><?= $c['duree_cycle'] ?> j</td>
            <td><?= $c['nb_plantations'] ?></td>
            <td>
                <a class="action" href="formCulture.php?id=<?= $c['id_culture'] ?>"><?= icone('modifier') ?> Modifier</a>
                <form method="POST" action="supprimerCulture.php" class="en-ligne" onsubmit="return confirm('Supprimer cette culture ?')">
                    <?= champCsrf() ?>
                    <input type="hidden" name="id" value="<?= $c['id_culture'] ?>">
                    <button type="submit" class="action supprimer"><?= icone('supprimer') ?> Supprimer</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
</table>
</div>
<?php require '../layout/bas.php'; ?>
