<?php
// READ (Front Office) : une simulation, son dernier résultat détaillé et l'historique de ses résultats
require_once '../../session.php';
require_once '../../Controller/SimulationC.php';
require_once '../../Controller/ResultatSimulationC.php';
exigerAgriculteur();

$smc = new SimulationC();
$id = (int) ($_GET['id'] ?? 0);
$s = $smc->getSimulation($id, $_SESSION['id']);     // seulement SES simulations
if (!$s) {
    message('Simulation introuvable.', 'erreur');
    header('Location: mesSimulations.php');
    exit;
}
$historique = (new ResultatSimulationC())->listeResultats($_SESSION['id'], $id);

// Détail des facteurs du calcul (mêmes formules que pour le résultat enregistré)
$detail = SimulationC::calculerSimulation($s);
$facteurs = [
    'Eau'         => [$detail['facteur_eau'], $detail['eau_disponible'] . ' mm disponibles (pluie + irrigation) pour un besoin de ' . $detail['besoin_eau'] . ' mm'],
    'Température' => [$detail['facteur_temperature'], number_format($s['temperature'], 1, ',', ' ') . ' °C (idéal : 20 °C)'],
    'Engrais'     => [$detail['facteur_engrais'], $s['engrais_kg_ha'] . ' kg/ha (maximum utile : 200 kg/ha)'],
];
$maxFinance = max(1, $s['revenu'], $s['cout']);

$titre = $s['nom'];
$pageActive = 'simulations';
require '../layout/front_haut.php';
?>
<a class="action" href="mesSimulations.php"><?= icone('retour') ?> Mes simulations</a>

<section class="bandeau">
    <img class="bandeau-photo" src="<?= imageCulture($s['culture_nom']) ?>" alt="">
    <h1><?= htmlspecialchars($s['nom']) ?></h1>
    <p><?= htmlspecialchars($s['culture_nom'] . ' (' . $s['variete'] . ')') ?> sur « <?= htmlspecialchars($s['parcelle_nom']) ?> »
        — <?= htmlspecialchars(SimulationC::resumeParametres($s)) ?><br>
        <span class="badge <?= SimulationC::classeRisque($s['risque']) ?>">Risque <?= $s['risque'] ?></span>
        <small class="muted">dernier calcul le <?= date('d/m/Y à H:i', strtotime($s['date_calcul'])) ?></small></p>
</section>

<div class="stats">
    <div class="stat"><div class="stat-icone"><?= icone('culture') ?></div>
        <div><strong><?= number_format($s['rendement'], 2, ',', ' ') ?> t/ha</strong><span>Rendement estimé</span></div></div>
    <div class="stat"><div class="stat-icone"><?= icone('sol') ?></div>
        <div><strong><?= number_format($s['production'], 1, ',', ' ') ?> t</strong><span>Production sur <?= number_format($s['superficie'], 2, ',', ' ') ?> ha</span></div></div>
    <div class="stat"><div class="stat-icone"><?= icone('humidite') ?></div>
        <div><strong><?= number_format($s['eau_m3'], 0, ',', ' ') ?> m³</strong><span>Eau d'irrigation</span></div></div>
    <div class="stat"><div class="stat-icone"><?= icone('argent') ?></div>
        <div><strong><?= number_format($s['marge'], 0, ',', ' ') ?> DT</strong><span>Marge estimée</span></div></div>
</div>

<div class="grille-2">
    <div class="carte">
        <h2><?= icone('graphique') ?> Pourquoi ce rendement ?</h2>
        <p class="muted">Rendement de référence en conditions idéales : <?= number_format($detail['reference']['rendement'], 1, ',', ' ') ?> t/ha
            (<?= htmlspecialchars($s['nom_categorie']) ?>). Chaque facteur le réduit ou l'augmente.</p>
        <?php foreach ($facteurs as $nom => [$valeur, $explication]): ?>
            <div class="facteur">
                <div class="facteur-titre"><strong><?= $nom ?></strong><span>× <?= number_format($valeur, 2, ',', ' ') ?></span></div>
                <div class="progression"><span style="width: <?= min(100, round($valeur / 1.1 * 100)) ?>%"></span></div>
                <small class="muted"><?= $explication ?></small>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="carte">
        <h2><?= icone('argent') ?> Bilan financier</h2>
        <div class="barre-finance">
            <span>Revenu</span>
            <div><i class="revenu" style="width: <?= round($s['revenu'] / $maxFinance * 100) ?>%"></i></div>
            <b><?= number_format($s['revenu'], 0, ',', ' ') ?> DT</b>
        </div>
        <div class="barre-finance">
            <span>Coût</span>
            <div><i class="cout" style="width: <?= round($s['cout'] / $maxFinance * 100) ?>%"></i></div>
            <b><?= number_format($s['cout'], 0, ',', ' ') ?> DT</b>
        </div>
        <p class="resultat-marge <?= $s['marge'] < 0 ? 'negatif' : 'positif' ?>">
            Marge : <?= number_format($s['marge'], 0, ',', ' ') ?> DT
            <small>soit <?= number_format($s['marge'] / $s['superficie'], 0, ',', ' ') ?> DT par hectare</small>
        </p>
        <ul class="infos">
            <li><?= icone('categorie') ?> Prix de vente : <?= number_format($detail['reference']['prix'], 0, ',', ' ') ?> DT/t
                <?= $s['variation_prix'] != 0 ? '(' . ($s['variation_prix'] > 0 ? '+' : '') . $s['variation_prix'] . ' % cette saison)' : '' ?></li>
            <li><?= icone('sol') ?> Coût de base : <?= number_format($detail['reference']['cout'], 0, ',', ' ') ?> DT/ha + engrais + eau</li>
        </ul>
    </div>
</div>

<?php $parcelles3d = [$historique[0] + ['titre' => $s['nom']]];      // bonus : la 3D du dernier résultat
require '../partials/parcelle_3d.php'; ?>

<div class="actions-page espace-bas">
    <a class="bouton" href="formSimulation.php?id=<?= $s['id_simulation'] ?>"><?= icone('modifier') ?> Changer les paramètres et recalculer</a>
    <a class="bouton bouton-clair" href="formPlantation.php?parcelle=<?= $s['id_parcelle'] ?>&amp;culture=<?= $s['id_culture'] ?>"><?= icone('culture') ?> Planter cette culture</a>
</div>

<!-- Historique des résultats (entité Résultat_Simulation) : chaque calcul est conservé -->
<div class="entete-section">
    <div>
        <h2>Historique des résultats</h2>
        <p><?= count($historique) ?> calcul(s). Cochez-en 2 à 4 pour les comparer.</p>
    </div>
</div>
<form id="comparer" method="GET" action="comparer.php" class="barre-comparer" onsubmit="return validerComparaison(this)">
    <span><?= icone('graphique') ?> <b id="nb-coches">0</b> résultat(s) choisi(s)</span>
    <span class="erreur" id="erreur_comparer"></span>
    <button type="submit"><?= icone('graphique') ?> Comparer</button>
</form>
<div class="tableau">
<table>
    <tr><th></th><th>Calcul</th><th>Rendement</th><th>Marge</th><th>Risque</th><th>Commentaire</th><th>Actions</th></tr>
    <?php foreach ($historique as $r): ?>
        <tr>
            <td><input type="checkbox" name="ids[]" value="<?= $r['id_resultat'] ?>" form="comparer" onchange="compterCoches()" aria-label="Comparer"></td>
            <td class="nowrap"><?= date('d/m/Y H:i', strtotime($r['date_calcul'])) ?>
                <?php if ($r['retenu']): ?><span class="badge badge-admin"><?= icone('etoile') ?> retenu</span><?php endif; ?>
                <span class="sous-texte"><?= htmlspecialchars($r['parametres']) ?></span></td>
            <td class="nowrap"><?= number_format($r['rendement'], 2, ',', ' ') ?> t/ha</td>
            <td class="nowrap <?= $r['marge'] < 0 ? 'negatif' : 'positif' ?>"><?= number_format($r['marge'], 0, ',', ' ') ?> DT</td>
            <td><span class="badge <?= SimulationC::classeRisque($r['risque']) ?>"><?= $r['risque'] ?></span></td>
            <td><?= htmlspecialchars($r['commentaire']) ?></td>
            <td>
                <a class="action" href="formResultat.php?id=<?= $r['id_resultat'] ?>"><?= icone('modifier') ?> Annoter</a>
                <form method="POST" action="supprimerResultat.php" class="en-ligne" onsubmit="return confirm('Supprimer ce résultat ?')">
                    <?= champCsrf() ?>
                    <input type="hidden" name="id" value="<?= $r['id_resultat'] ?>">
                    <button type="submit" class="action supprimer" title="Supprimer"><?= icone('supprimer') ?></button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
</table>
</div>
<?php require '../layout/bas.php'; ?>
