<?php
// READ (Back Office) : tous les résultats de simulation (JOIN simulation, parcelle, exploitation, utilisateur, culture)
require_once '../../session.php';
require_once '../../Controller/ResultatSimulationC.php';
exigerAdmin();

$rc = new ResultatSimulationC();
$filtreSimulation = (int) ($_GET['simulation'] ?? 0);
$filtreRisque = $_GET['risque'] ?? '';
$liste = $rc->listeResultats(null, $filtreSimulation, $filtreRisque);

// Indicateurs : marge moyenne, meilleur résultat, nombre de résultats retenus
$margeMoyenne = 0;
$meilleur = null;
$retenus = 0;
foreach ($liste as $r) {
    $margeMoyenne += $r['marge'];
    if ($meilleur === null || $r['marge'] > $meilleur['marge']) {
        $meilleur = $r;
    }
    $retenus += $r['retenu'];
}
$margeMoyenne = count($liste) > 0 ? $margeMoyenne / count($liste) : 0;

$titre = 'Résultats de simulation';
$pageActive = 'resultats';
require '../layout/back_haut.php';
?>
<div class="entete-section">
    <div>
        <h2>Résultats de simulation</h2>
        <p>Chaque calcul d'une simulation est conservé. Une simulation garde toujours au moins un résultat.</p>
    </div>
</div>

<div class="stats">
    <div class="stat"><div class="stat-icone"><?= icone('graphique') ?></div>
        <div><strong><?= count($liste) ?></strong><span>Résultats</span></div></div>
    <div class="stat"><div class="stat-icone"><?= icone('argent') ?></div>
        <div><strong><?= number_format($margeMoyenne, 0, ',', ' ') ?> DT</strong><span>Marge moyenne</span></div></div>
    <div class="stat"><div class="stat-icone"><?= icone('etoile') ?></div>
        <div><strong><?= $retenus ?></strong><span>Résultats retenus</span></div></div>
</div>

<form class="filtres" method="GET">
    <select name="risque">
        <option value="">Tous les niveaux de risque</option>
        <?php foreach (['faible', 'moyen', 'élevé'] as $niveau): ?>
            <option value="<?= $niveau ?>" <?= $niveau === $filtreRisque ? 'selected' : '' ?>>Risque <?= $niveau ?></option>
        <?php endforeach; ?>
    </select>
    <?php if ($filtreSimulation > 0): ?><input type="hidden" name="simulation" value="<?= $filtreSimulation ?>"><?php endif; ?>
    <button type="submit">Filtrer</button>
    <?php if ($filtreSimulation > 0 || $filtreRisque !== ''): ?><a class="action" href="listeResultats.php">Effacer</a><?php endif; ?>
</form>

<div class="tableau">
<table>
    <tr><th>Calcul</th><th>Simulation</th><th>Propriétaire</th><th>Rendement</th><th>Marge</th><th>Risque</th><th>Actions</th></tr>
    <?php if (empty($liste)): ?>
        <tr><td colspan="7" class="vide">Aucun résultat.</td></tr>
    <?php endif; ?>
    <?php foreach ($liste as $r): ?>
        <tr>
            <td class="nowrap"><?= date('d/m/Y H:i', strtotime($r['date_calcul'])) ?>
                <?php if ($r['retenu']): ?><span class="badge badge-admin">retenu</span><?php endif; ?></td>
            <td><img class="vignette" src="<?= imageCulture($r['culture_nom']) ?>" alt=""><strong><?= htmlspecialchars($r['simulation_nom']) ?></strong>
                <span class="sous-texte"><?= htmlspecialchars($r['parametres']) ?></span></td>
            <td><?= htmlspecialchars($r['proprietaire_prenom'] . ' ' . $r['proprietaire_nom']) ?>
                <span class="sous-texte"><?= htmlspecialchars($r['parcelle_nom']) ?></span></td>
            <td class="nowrap"><?= number_format($r['rendement'], 2, ',', ' ') ?> t/ha</td>
            <td class="nowrap <?= $r['marge'] < 0 ? 'negatif' : 'positif' ?>"><?= number_format($r['marge'], 0, ',', ' ') ?> DT</td>
            <td><span class="badge <?= SimulationC::classeRisque($r['risque']) ?>"><?= $r['risque'] ?></span></td>
            <td>
                <a class="action" href="formResultat.php?id=<?= $r['id_resultat'] ?>"><?= icone('modifier') ?> Annoter</a>
                <form method="POST" action="supprimerResultat.php" class="en-ligne" onsubmit="return confirm('Supprimer ce résultat ?')">
                    <?= champCsrf() ?>
                    <input type="hidden" name="id" value="<?= $r['id_resultat'] ?>">
                    <button type="submit" class="action supprimer"><?= icone('supprimer') ?> Supprimer</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
</table>
</div>
<?php require '../layout/bas.php'; ?>
