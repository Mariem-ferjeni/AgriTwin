<?php
// READ (Back Office) : toutes les parcelles avec exploitation et propriétaire (double JOIN) + filtres
require_once '../../session.php';
require_once '../../Controller/ParcelleC.php';
require_once '../../Controller/PlantationC.php';
exigerAdmin();

$pc = new ParcelleC();
$recherche = trim($_GET['recherche'] ?? '');
$filtreExploitation = (int) ($_GET['exploitation'] ?? 0);
$filtreSol = $_GET['sol'] ?? '';
$liste = $pc->listeParcelles(null, $recherche, $filtreExploitation, $filtreSol);
$exploitations = $pc->occupationExploitations();
$plc = new PlantationC();
$principales = $plc->culturesPrincipales();      // culture principale -> vignette

$surface = 0;
$nbInterventions = 0;
foreach ($liste as $p) {
    $surface += $p['superficie'];
    $nbInterventions += $p['nb_interventions'];
}

$titre = 'Parcelles';
$pageActive = 'parcelles';
require '../layout/back_haut.php';
?>
<div class="entete-section">
    <div>
        <h2>Gestion des parcelles</h2>
        <p>Toutes les parcelles, leur exploitation et leur propriétaire.</p>
    </div>
    <a class="bouton" href="formParcelle.php"><?= icone('ajouter') ?> Ajouter une parcelle</a>
</div>

<div class="stats">
    <div class="stat"><div class="stat-icone"><?= icone('parcelle') ?></div>
        <div><strong><?= count($liste) ?></strong><span>Parcelles</span></div></div>
    <div class="stat"><div class="stat-icone"><?= icone('sol') ?></div>
        <div><strong><?= number_format($surface, 2, ',', ' ') ?> ha</strong><span>Surface des parcelles</span></div></div>
    <div class="stat"><div class="stat-icone"><?= icone('intervention') ?></div>
        <div><strong><?= $nbInterventions ?></strong><span>Interventions</span></div></div>
</div>

<form class="filtres" method="GET">
    <div class="champ-recherche">
        <?= icone('chercher') ?>
        <input type="text" name="recherche" value="<?= htmlspecialchars($recherche) ?>" placeholder="Rechercher par nom ou localisation…">
    </div>
    <select name="exploitation">
        <option value="0">Toutes les exploitations</option>
        <?php foreach ($exploitations as $e): ?>
            <option value="<?= $e['id_exploitation'] ?>" <?= $e['id_exploitation'] == $filtreExploitation ? 'selected' : '' ?>><?= htmlspecialchars($e['nom']) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="sol">
        <option value="">Tous les sols</option>
        <?php foreach (ParcelleC::TYPES_SOL as $sol): ?>
            <option value="<?= $sol ?>" <?= $sol === $filtreSol ? 'selected' : '' ?>><?= ucfirst($sol) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit">Filtrer</button>
    <?php if ($recherche !== '' || $filtreExploitation > 0 || $filtreSol !== ''): ?>
        <a class="action" href="listeParcelles.php">Effacer</a>
    <?php endif; ?>
</form>

<?php require '../partials/carte_parcelles.php'; ?>

<div class="tableau">
<table>
    <tr><th>ID</th><th>Parcelle</th><th>Exploitation</th><th>Propriétaire</th><th>Superficie</th><th>Sol</th><th>Interventions</th><th>Actions</th></tr>
    <?php if (empty($liste)): ?>
        <tr><td colspan="8" class="vide">Aucune parcelle trouvée.</td></tr>
    <?php endif; ?>
    <?php foreach ($liste as $p): ?>
        <tr>
            <td><?= $p['id_parcelle'] ?></td>
            <td><img class="vignette" src="<?= imageCulture($principales['parcelle'][$p['id_parcelle']] ?? '') ?>" alt=""><strong><?= htmlspecialchars($p['nom']) ?></strong>
                <span class="sous-texte"><?= htmlspecialchars($p['localisation']) ?></span></td>
            <td><?= htmlspecialchars($p['exploitation_nom']) ?></td>
            <td><?= htmlspecialchars($p['proprietaire_nom'] . ' ' . $p['proprietaire_prenom']) ?></td>
            <td><?= number_format($p['superficie'], 2, ',', ' ') ?> ha</td>
            <td><span class="badge badge-terre"><?= htmlspecialchars($p['type_sol']) ?></span></td>
            <td><a href="listeInterventions.php?parcelle=<?= $p['id_parcelle'] ?>"><?= $p['nb_interventions'] ?> intervention(s)</a></td>
            <td>
                <a class="action" href="formParcelle.php?id=<?= $p['id_parcelle'] ?>"><?= icone('modifier') ?> Modifier</a>
                <form method="POST" action="supprimerParcelle.php" class="en-ligne"
                      onsubmit="return confirm('Supprimer cette parcelle, ses <?= $p['nb_interventions'] ?> intervention(s) et ses plantations ?')">
                    <?= champCsrf() ?>
                    <input type="hidden" name="id" value="<?= $p['id_parcelle'] ?>">
                    <button type="submit" class="action supprimer"><?= icone('supprimer') ?> Supprimer</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
</table>
</div>
<?php require '../layout/bas.php'; ?>
