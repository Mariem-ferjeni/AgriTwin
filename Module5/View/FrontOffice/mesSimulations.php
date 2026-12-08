<?php
// READ (Front Office) : les simulations des parcelles de l'agriculteur connecté + choix pour la comparaison
require_once '../../session.php';
require_once '../../Controller/SimulationC.php';
require_once '../../Controller/ParcelleC.php';
require_once '../../Controller/CultureC.php';
exigerAgriculteur();

$smc = new SimulationC();
$filtreParcelle = (int) ($_GET['parcelle'] ?? 0);
$filtreCulture = (int) ($_GET['culture'] ?? 0);
// Règle SI1 : seulement les simulations de SES parcelles
$liste = $smc->listeSimulations($_SESSION['id'], $filtreParcelle, $filtreCulture);
$parcelles = (new ParcelleC())->listeParcelles($_SESSION['id']);
$cultures = (new CultureC())->listeCultures();

// Indicateurs de la page (calculés sur le DERNIER résultat de chaque simulation)
$meilleure = null;
$eauTotale = 0;
$risquees = 0;
foreach ($liste as $s) {
    if ($meilleure === null || $s['marge'] > $meilleure['marge']) {
        $meilleure = $s;
    }
    $eauTotale += $s['eau_m3'];
    if ($s['risque'] === 'élevé') {
        $risquees++;
    }
}

$titre = 'Mes simulations';
$pageActive = 'simulations';
require '../layout/front_haut.php';
?>
<section class="bandeau">
    <img class="bandeau-photo" src="../assets/images/champ.jpg" alt="">
    <h1>Simulations</h1>
    <p>Testez une culture sur une parcelle avant de la planter : rendement, eau, coûts et marge selon la saison.</p>
</section>

<div class="stats">
    <div class="stat"><div class="stat-icone"><?= icone('simulation') ?></div>
        <div><strong><?= count($liste) ?></strong><span>Simulations</span></div></div>
    <div class="stat"><div class="stat-icone"><?= icone('argent') ?></div>
        <div><strong><?= $meilleure ? number_format($meilleure['marge'], 0, ',', ' ') . ' DT' : '—' ?></strong>
            <span>Meilleure marge<?= $meilleure ? ' · ' . htmlspecialchars($meilleure['culture_nom']) : '' ?></span></div></div>
    <div class="stat"><div class="stat-icone"><?= icone('humidite') ?></div>
        <div><strong><?= number_format($eauTotale, 0, ',', ' ') ?> m³</strong><span>Eau d'irrigation prévue</span></div></div>
    <div class="stat"><div class="stat-icone"><?= icone('scenario') ?></div>
        <div><strong><?= $risquees ?></strong><span>À risque élevé</span></div></div>
</div>

<div class="entete-section">
    <div>
        <h2>Mes simulations</h2>
        <p>Cochez 2 à 4 résultats puis cliquez sur « Comparer ».</p>
    </div>
    <a class="bouton" href="formSimulation.php"><?= icone('ajouter') ?> Nouvelle simulation</a>
</div>

<form class="filtres" method="GET">
    <select name="parcelle">
        <option value="0">Toutes les parcelles</option>
        <?php foreach ($parcelles as $p): ?>
            <option value="<?= $p['id_parcelle'] ?>" <?= $p['id_parcelle'] == $filtreParcelle ? 'selected' : '' ?>><?= htmlspecialchars($p['nom']) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="culture">
        <option value="0">Toutes les cultures</option>
        <?php foreach ($cultures as $c): ?>
            <option value="<?= $c['id_culture'] ?>" <?= $c['id_culture'] == $filtreCulture ? 'selected' : '' ?>><?= htmlspecialchars($c['nom']) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit">Filtrer</button>
    <?php if ($filtreParcelle > 0 || $filtreCulture > 0): ?><a class="action" href="mesSimulations.php">Effacer</a><?php endif; ?>
</form>

<?php if (empty($liste)): ?>
    <p class="carte vide">Aucune simulation. <a href="formSimulation.php">Lancez votre première simulation</a>.</p>
<?php else: ?>
<!-- Formulaire de comparaison : les cases à cocher des cartes y sont rattachées par l'attribut form="comparer" -->
<form id="comparer" method="GET" action="comparer.php" class="barre-comparer" onsubmit="return validerComparaison(this)">
    <span><?= icone('graphique') ?> <b id="nb-coches">0</b> résultat(s) choisi(s)</span>
    <span class="erreur" id="erreur_comparer"></span>
    <button type="submit"><?= icone('graphique') ?> Comparer</button>
</form>

<div class="grille-cartes">
    <?php foreach ($liste as $s): ?>
        <article class="carte-element">
            <div class="carte-element-haut" style="background-image: url('<?= imageCulture($s['culture_nom']) ?>')">
                <span class="badge"><?= $s['nb_resultats'] ?> calcul(s)</span>
                <!-- On compare le DERNIER résultat de la simulation -->
                <label class="case-comparer" title="Ajouter le dernier résultat à la comparaison">
                    <input type="checkbox" name="ids[]" value="<?= $s['id_resultat'] ?>" form="comparer" onchange="compterCoches()"> Comparer
                </label>
            </div>
            <div class="carte-element-corps">
                <h3><?= htmlspecialchars($s['nom']) ?></h3>
                <ul class="infos">
                    <li><?= icone('culture') ?> <?= htmlspecialchars($s['culture_nom'] . ' (' . $s['variete'] . ')') ?></li>
                    <li><?= icone('parcelle') ?> <?= htmlspecialchars($s['parcelle_nom']) ?> · <?= number_format($s['superficie'], 2, ',', ' ') ?> ha</li>
                    <li><?= icone('pluie') ?> <?= $s['pluie_mm'] ?> mm · <?= number_format($s['temperature'], 1, ',', ' ') ?> °C · irrigation <?= $s['irrigation_mm'] ?> mm</li>
                </ul>
                <div class="chiffres">
                    <div><strong><?= number_format($s['rendement'], 1, ',', ' ') ?></strong><span>t/ha</span></div>
                    <div><strong><?= number_format($s['production'], 1, ',', ' ') ?></strong><span>tonnes</span></div>
                    <div class="<?= $s['marge'] < 0 ? 'negatif' : 'positif' ?>"><strong><?= number_format($s['marge'], 0, ',', ' ') ?></strong><span>DT de marge</span></div>
                </div>
                <span class="badge <?= SimulationC::classeRisque($s['risque']) ?>">Risque <?= $s['risque'] ?></span>
            </div>
            <div class="carte-element-pied">
                <a class="action" href="simulation.php?id=<?= $s['id_simulation'] ?>"><?= icone('voir') ?> Résultats et 3D</a>
                <a class="action" href="formSimulation.php?id=<?= $s['id_simulation'] ?>"><?= icone('modifier') ?> Modifier</a>
                <form method="POST" action="supprimerSimulation.php" class="en-ligne" onsubmit="return confirm('Supprimer cette simulation et tous ses résultats ?')">
                    <?= champCsrf() ?>
                    <input type="hidden" name="id" value="<?= $s['id_simulation'] ?>">
                    <button type="submit" class="action supprimer" title="Supprimer"><?= icone('supprimer') ?></button>
                </form>
            </div>
        </article>
    <?php endforeach; ?>
</div>
<?php endif; ?>
<?php require '../layout/bas.php'; ?>
