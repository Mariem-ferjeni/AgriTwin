<?php
// READ (Front Office) : comparaison de 2 à 4 résultats côte à côte (règle R5)
require_once '../../session.php';
require_once '../../Controller/ResultatSimulationC.php';
exigerAgriculteur();

$rc = new ResultatSimulationC();
$ids = isset($_GET['ids']) && is_array($_GET['ids']) ? $_GET['ids'] : [];
// Seulement SES résultats : les identifiants d'un autre agriculteur sont ignorés
$liste = $rc->resultatsAComparer($ids, $_SESSION['id']);
if (count($liste) < 2 || count($liste) > 4) {
    message('Choisissez entre 2 et 4 de vos résultats pour les comparer.', 'erreur');
    header('Location: mesSimulations.php');
    exit;
}

// Indicateurs comparés : [libellé, colonne, unité, décimales, meilleur = 'max' ou 'min']
$indicateurs = [
    ['Rendement',            'rendement',  't/ha', 2, 'max'],
    ['Production',           'production', 't',    1, 'max'],
    ["Eau d'irrigation",     'eau_m3',     'm³',   0, 'min'],
    ['Coût',                 'cout',       'DT',   0, 'min'],
    ['Revenu',               'revenu',     'DT',   0, 'max'],
    ['Marge',                'marge',      'DT',   0, 'max'],
];
$niveauRisque = ['faible' => 1, 'moyen' => 2, 'élevé' => 3];

$plusRentable = $liste[0];
$maxMarge = 1;
foreach ($liste as $s) {
    if ($s['marge'] > $plusRentable['marge']) {
        $plusRentable = $s;
    }
    $maxMarge = max($maxMarge, abs($s['marge']));
}

$titre = 'Comparer des résultats';
$pageActive = 'simulations';
require '../layout/front_haut.php';
?>
<a class="action" href="mesSimulations.php"><?= icone('retour') ?> Mes simulations</a>

<div class="entete-section">
    <div>
        <h2>Comparaison de <?= count($liste) ?> résultats</h2>
        <p>La meilleure valeur de chaque ligne est mise en vert.</p>
    </div>
</div>

<div class="tableau">
<table class="table-comparer">
    <tr>
        <th>Indicateur</th>
        <?php foreach ($liste as $s): ?>
            <th><img class="vignette" src="<?= imageCulture($s['culture_nom']) ?>" alt="">
                <a href="simulation.php?id=<?= $s['id_simulation'] ?>"><?= htmlspecialchars($s['simulation_nom']) ?></a>
                <span class="sous-texte">calcul du <?= date('d/m/Y H:i', strtotime($s['date_calcul'])) ?></span></th>
        <?php endforeach; ?>
    </tr>
    <tr><td>Culture</td>
        <?php foreach ($liste as $s): ?><td><?= htmlspecialchars($s['culture_nom']) ?></td><?php endforeach; ?></tr>
    <tr><td>Parcelle</td>
        <?php foreach ($liste as $s): ?><td><?= htmlspecialchars($s['parcelle_nom']) ?></td><?php endforeach; ?></tr>
    <tr><td>Paramètres</td>
        <?php foreach ($liste as $s): ?><td><small><?= htmlspecialchars($s['parametres']) ?></small></td><?php endforeach; ?></tr>
    <?php foreach ($indicateurs as [$libelle, $col, $unite, $dec, $sens]):
        $valeurs = array_column($liste, $col);
        $meilleur = $sens === 'max' ? max($valeurs) : min($valeurs); ?>
        <tr><td><strong><?= $libelle ?></strong></td>
            <?php foreach ($liste as $s): ?>
                <td class="<?= $s[$col] == $meilleur ? 'meilleur' : '' ?>"><?= number_format($s[$col], $dec, ',', ' ') ?> <?= $unite ?></td>
            <?php endforeach; ?>
        </tr>
    <?php endforeach; ?>
    <tr><td><strong>Risque</strong></td>
        <?php $risqueMin = min(array_map(fn($s) => $niveauRisque[$s['risque']] ?? 3, $liste));
        foreach ($liste as $s): ?>
            <td class="<?= ($niveauRisque[$s['risque']] ?? 3) == $risqueMin ? 'meilleur' : '' ?>">
                <span class="badge <?= SimulationC::classeRisque($s['risque']) ?>"><?= $s['risque'] ?></span></td>
        <?php endforeach; ?>
    </tr>
</table>
</div>

<?php // Bonus : les parcelles comparées, côte à côte en 3D
$parcelles3d = array_map(fn($r) => $r + ['titre' => $r['simulation_nom']], $liste);
require '../partials/parcelle_3d.php'; ?>

<div class="carte">
    <h2><?= icone('graphique') ?> Marge de chaque résultat</h2>
    <?php foreach ($liste as $s): ?>
        <div class="barre-finance">
            <span><?= htmlspecialchars($s['simulation_nom']) ?> (<?= date('d/m H:i', strtotime($s['date_calcul'])) ?>)</span>
            <div><i class="<?= $s['marge'] < 0 ? 'cout' : 'revenu' ?>" style="width: <?= round(abs($s['marge']) / $maxMarge * 100) ?>%"></i></div>
            <b class="<?= $s['marge'] < 0 ? 'negatif' : 'positif' ?>"><?= number_format($s['marge'], 0, ',', ' ') ?> DT</b>
        </div>
    <?php endforeach; ?>
    <p class="conclusion"><?= icone('culture') ?>
        Le plus rentable : <strong><?= htmlspecialchars($plusRentable['simulation_nom']) ?></strong>
        (<?= htmlspecialchars($plusRentable['culture_nom']) ?>, calcul du <?= date('d/m/Y', strtotime($plusRentable['date_calcul'])) ?>)
        avec <?= number_format($plusRentable['marge'], 0, ',', ' ') ?> DT de marge.</p>
</div>
<?php require '../layout/bas.php'; ?>
