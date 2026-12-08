<?php
// READ (Back Office) : toutes les simulations (JOIN parcelle, exploitation, propriétaire, culture, catégorie + dernier résultat)
require_once '../../session.php';
require_once '../../Controller/SimulationC.php';
require_once '../../Controller/CultureC.php';
exigerAdmin();

$smc = new SimulationC();
$filtreCulture = (int) ($_GET['culture'] ?? 0);
$liste = $smc->listeSimulations(null, 0, $filtreCulture);
$cultures = (new CultureC())->listeCultures();

$margeTotale = 0;
$eauTotale = 0;
foreach ($liste as $s) {
    $margeTotale += $s['marge'];
    $eauTotale += $s['eau_m3'];
}

$titre = 'Simulations';
$pageActive = 'simulations';
require '../layout/back_haut.php';
?>
<div class="entete-section">
    <div>
        <h2>Simulations agricoles</h2>
        <p>Toutes les simulations des agriculteurs, avec leur dernier résultat.</p>
    </div>
    <a class="bouton" href="formSimulation.php"><?= icone('ajouter') ?> Ajouter une simulation</a>
</div>

<div class="stats">
    <div class="stat"><div class="stat-icone"><?= icone('simulation') ?></div>
        <div><strong><?= count($liste) ?></strong><span>Simulations</span></div></div>
    <div class="stat"><div class="stat-icone"><?= icone('argent') ?></div>
        <div><strong><?= number_format($margeTotale, 0, ',', ' ') ?> DT</strong><span>Marge totale estimée</span></div></div>
    <div class="stat"><div class="stat-icone"><?= icone('humidite') ?></div>
        <div><strong><?= number_format($eauTotale, 0, ',', ' ') ?> m³</strong><span>Eau d'irrigation</span></div></div>
</div>

<form class="filtres" method="GET">
    <select name="culture">
        <option value="0">Toutes les cultures</option>
        <?php foreach ($cultures as $c): ?>
            <option value="<?= $c['id_culture'] ?>" <?= $c['id_culture'] == $filtreCulture ? 'selected' : '' ?>><?= htmlspecialchars($c['nom']) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit">Filtrer</button>
    <?php if ($filtreCulture > 0): ?><a class="action" href="listeSimulations.php">Effacer</a><?php endif; ?>
</form>

<div class="tableau">
<table>
    <tr><th>Simulation</th><th>Parcelle / propriétaire</th><th>Paramètres</th><th>Rendement</th><th>Marge</th><th>Risque</th><th>Actions</th></tr>
    <?php if (empty($liste)): ?>
        <tr><td colspan="7" class="vide">Aucune simulation.</td></tr>
    <?php endif; ?>
    <?php foreach ($liste as $s): ?>
        <tr>
            <td><img class="vignette" src="<?= imageCulture($s['culture_nom']) ?>" alt=""><strong><?= htmlspecialchars($s['nom']) ?></strong>
                <span class="sous-texte"><?= htmlspecialchars($s['culture_nom']) ?> · <?= number_format($s['superficie'], 2, ',', ' ') ?> ha</span></td>
            <td><?= htmlspecialchars($s['parcelle_nom']) ?>
                <span class="sous-texte"><?= htmlspecialchars($s['exploitation_nom'] . ' · ' . $s['proprietaire_prenom'] . ' ' . $s['proprietaire_nom']) ?></span></td>
            <td><small><?= $s['pluie_mm'] ?> mm · <?= number_format($s['temperature'], 1, ',', ' ') ?> °C<br>irrig. <?= $s['irrigation_mm'] ?> mm</small>
                <a class="sous-texte" href="listeResultats.php?simulation=<?= $s['id_simulation'] ?>"><?= $s['nb_resultats'] ?> résultat(s)</a></td>
            <td class="nowrap"><?= number_format($s['rendement'], 2, ',', ' ') ?> t/ha</td>
            <td class="nowrap <?= $s['marge'] < 0 ? 'negatif' : 'positif' ?>"><?= number_format($s['marge'], 0, ',', ' ') ?> DT</td>
            <td><span class="badge <?= SimulationC::classeRisque($s['risque']) ?>"><?= $s['risque'] ?></span></td>
            <td>
                <a class="action" href="formSimulation.php?id=<?= $s['id_simulation'] ?>"><?= icone('modifier') ?> Modifier</a>
                <form method="POST" action="supprimerSimulation.php" class="en-ligne" onsubmit="return confirm('Supprimer cette simulation et ses résultats ?')">
                    <?= champCsrf() ?>
                    <input type="hidden" name="id" value="<?= $s['id_simulation'] ?>">
                    <button type="submit" class="action supprimer"><?= icone('supprimer') ?> Supprimer</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
</table>
</div>
<?php require '../layout/bas.php'; ?>
