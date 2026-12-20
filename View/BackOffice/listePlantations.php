<?php
// READ (Back Office) : toutes les plantations (JOIN culture, catégorie, parcelle, exploitation, utilisateur)
require_once '../../session.php';
require_once '../../Controller/PlantationC.php';
require_once '../../Controller/CategorieCultureC.php';
exigerAdmin();

$plc = new PlantationC();
$kc = new CategorieCultureC();
$filtreCategorie = (int) ($_GET['categorie'] ?? 0);
$liste = $plc->listePlantations(null, 0, $filtreCategorie);
$categories = $kc->listeCategories();

$surface = 0;
foreach ($liste as $pl) {
    $surface += $pl['superficie'];
}

$titre = 'Plantations';
$pageActive = 'plantations';
require '../layout/back_haut.php';
?>
<div class="entete-section">
    <div>
        <h2>Plantations</h2>
        <p>Ce qui est cultivé sur chaque parcelle, avec la date de récolte prévue.</p>
    </div>
    <a class="bouton" href="formPlantation.php"><?= icone('ajouter') ?> Ajouter une plantation</a>
</div>

<div class="stats">
    <div class="stat"><div class="stat-icone"><?= icone('culture') ?></div>
        <div><strong><?= count($liste) ?></strong><span>Plantations</span></div></div>
    <div class="stat"><div class="stat-icone"><?= icone('sol') ?></div>
        <div><strong><?= number_format($surface, 2, ',', ' ') ?> ha</strong><span>Surface plantée</span></div></div>
</div>

<form class="filtres" method="GET">
    <select name="categorie">
        <option value="0">Toutes les catégories</option>
        <?php foreach ($categories as $k): ?>
            <option value="<?= $k['id_categorie'] ?>" <?= $k['id_categorie'] == $filtreCategorie ? 'selected' : '' ?>><?= htmlspecialchars($k['nom_categorie']) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit">Filtrer</button>
    <?php if ($filtreCategorie > 0): ?><a class="action" href="listePlantations.php">Effacer</a><?php endif; ?>
</form>

<div class="tableau">
<table>
    <tr><th>Culture</th><th>Parcelle</th><th>Propriétaire</th><th>Surface</th><th>Plantation</th><th>Récolte prévue</th><th>Actions</th></tr>
    <?php if (empty($liste)): ?>
        <tr><td colspan="7" class="vide">Aucune plantation.</td></tr>
    <?php endif; ?>
    <?php foreach ($liste as $pl): $statut = PlantationC::statut($pl['date_recolte'], $pl['date_plantation']); ?>
        <tr>
            <td><img class="vignette" src="<?= imageCulture($pl['culture_nom']) ?>" alt=""><strong><?= htmlspecialchars($pl['culture_nom']) ?></strong>
                <span class="sous-texte"><?= htmlspecialchars($pl['variete'] . ' · ' . $pl['nom_categorie']) ?></span></td>
            <td><?= htmlspecialchars($pl['parcelle_nom']) ?>
                <span class="sous-texte"><?= htmlspecialchars($pl['exploitation_nom']) ?></span></td>
            <td><?= htmlspecialchars($pl['proprietaire_nom'] . ' ' . $pl['proprietaire_prenom']) ?></td>
            <td><?= number_format($pl['superficie'], 2, ',', ' ') ?> ha</td>
            <td><?= date('d/m/Y', strtotime($pl['date_plantation'])) ?>
                <?php if ($statut === 'Planifiée'): ?><span class="sous-texte"><?= PlantationC::plantationProche($pl['date_plantation']) ? '⚠ ' : '' ?><?= PlantationC::compteARebours($pl['date_plantation']) ?></span><?php endif; ?></td>
            <td><?= date('d/m/Y', strtotime($pl['date_recolte'])) ?>
                <span class="badge <?= PlantationC::classeStatut($statut) ?>"><?= $statut ?></span></td>
            <td>
                <a class="action" href="formPlantation.php?id=<?= $pl['id_plantation'] ?>"><?= icone('modifier') ?> Modifier</a>
                <form method="POST" action="supprimerPlantation.php" class="en-ligne" onsubmit="return confirm('Supprimer cette plantation ?')">
                    <?= champCsrf() ?>
                    <input type="hidden" name="id" value="<?= $pl['id_plantation'] ?>">
                    <button type="submit" class="action supprimer"><?= icone('supprimer') ?> Supprimer</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
</table>
</div>
<?php require '../layout/bas.php'; ?>
