<?php
// READ (Front Office) : détail d'une parcelle + ses interventions (relation parcelle 1 ── * intervention)
require_once '../../session.php';
require_once '../../Controller/ParcelleC.php';
require_once '../../Controller/InterventionC.php';
require_once '../../Controller/PlantationC.php';
exigerAgriculteur();

$pc = new ParcelleC();
$ic = new InterventionC();
$id = (int) ($_GET['id'] ?? 0);
$parcelle = $pc->getParcelle($id, $_SESSION['id']);      // règle P1 : seulement SES parcelles
if (!$parcelle) {
    message('Parcelle introuvable.', 'erreur');
    header('Location: mesParcelles.php');
    exit;
}
$interventions = $ic->listeInterventions($id, $_SESSION['id']);
$plc = new PlantationC();
$plantations = $plc->listePlantations($_SESSION['id'], $id);     // [Module 4] cultures de cette parcelle

// Indicateurs calculés en PHP : nombre par statut, coût total et coût par type d'intervention
$realisees = $planifiees = 0;
$coutTotal = 0;
$coutParType = [];
foreach ($interventions as $i) {
    if ($i['statut'] === 'réalisée') {
        $realisees++;
    } else {
        $planifiees++;
    }
    $coutTotal += $i['cout'];
    $coutParType[$i['type_intervention']] = ($coutParType[$i['type_intervention']] ?? 0) + $i['cout'];
}
arsort($coutParType);
$coutMax = max(1, max($coutParType ?: [0]));

$titre = $parcelle['nom'];
$pageActive = 'parcelles';
require '../layout/front_haut.php';
?>
<a class="action" href="mesParcelles.php"><?= icone('retour') ?> Retour aux parcelles</a>

<section class="bandeau bandeau-petit">
    <img class="bandeau-photo" src="<?= imageCulture($plc->culturesPrincipales($_SESSION['id'])['parcelle'][$id] ?? '') ?>" alt="">
    <?= videoFond(videoCulture($plc->culturesPrincipales($_SESSION['id'])['parcelle'][$id] ?? ''), 'bandeau-photo') ?>
    <h1><?= htmlspecialchars($parcelle['nom']) ?></h1>
    <p><?= icone('exploitation') ?> <?= htmlspecialchars($parcelle['exploitation_nom']) ?> ·
       <?= icone('lieu') ?> <?= htmlspecialchars($parcelle['localisation']) ?> ·
       <?= number_format($parcelle['superficie'], 2, ',', ' ') ?> ha ·
       sol <?= htmlspecialchars($parcelle['type_sol']) ?></p>
</section>

<div class="stats">
    <div class="stat"><div class="stat-icone"><?= icone('intervention') ?></div>
        <div><strong><?= $realisees ?></strong><span>Interventions réalisées</span></div></div>
    <div class="stat"><div class="stat-icone"><?= icone('calendrier') ?></div>
        <div><strong><?= $planifiees ?></strong><span>Planifiées</span></div></div>
    <div class="stat"><div class="stat-icone"><?= icone('argent') ?></div>
        <div><strong><?= number_format($coutTotal, 0, ',', ' ') ?> DT</strong><span>Coût des interventions</span></div></div>
</div>

<!-- [Module 4] Cultures plantées sur cette parcelle -->
<div class="entete-section">
    <div>
        <h2>Cultures plantées</h2>
        <p><?= count($plantations) ?> plantation(s) sur cette parcelle.</p>
    </div>
    <a class="bouton bouton-jaune" href="formPlantation.php?parcelle=<?= $id ?>"><?= icone('culture') ?> Planter une culture</a>
</div>
<?php if (!empty($plantations)): ?>
<div class="tableau espace-bas">
<table>
    <tr><th>Culture</th><th>Surface</th><th>Plantation</th><th>Récolte prévue</th></tr>
    <?php foreach ($plantations as $pl): $statut = PlantationC::statut($pl['date_recolte'], $pl['date_plantation']); ?>
        <tr>
            <td><strong><?= htmlspecialchars($pl['culture_nom']) ?></strong> <span class="sous-texte"><?= htmlspecialchars($pl['variete']) ?></span></td>
            <td><?= number_format($pl['superficie'], 2, ',', ' ') ?> ha</td>
            <td><?= date('d/m/Y', strtotime($pl['date_plantation'])) ?>
                <?php if ($statut === 'Planifiée'): ?><span class="sous-texte"><?= PlantationC::plantationProche($pl['date_plantation']) ? '⚠ ' : '' ?><?= PlantationC::compteARebours($pl['date_plantation']) ?></span><?php endif; ?></td>
            <td><?= date('d/m/Y', strtotime($pl['date_recolte'])) ?> <span class="badge <?= PlantationC::classeStatut($statut) ?>"><?= $statut ?></span></td>
        </tr>
    <?php endforeach; ?>
</table>
</div>
<?php endif; ?>

<?php if (!empty($coutParType)): ?>
<div class="carte espace-bas">
    <h3>Coût par type d'intervention</h3>
    <!-- Petit graphique en barres : la hauteur de chaque barre est proportionnelle au coût -->
    <div class="graphique">
        <?php foreach ($coutParType as $type => $cout): ?>
            <div class="barre" title="<?= number_format($cout, 0, ',', ' ') ?> DT">
                <span style="height: <?= max(3, round($cout / $coutMax * 100)) ?>%"></span>
                <small><?= ucfirst(htmlspecialchars($type)) ?></small>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<div class="entete-section">
    <div>
        <h2>Interventions agricoles</h2>
        <p><?= count($interventions) ?> intervention(s), de la plus récente à la plus ancienne.</p>
    </div>
    <div class="actions-page">
        <a class="bouton bouton-clair" href="journal.php?parcelle=<?= $id ?>"><?= icone('journal') ?> Journal de bord</a>
        <a class="bouton" href="formIntervention.php?parcelle=<?= $id ?>"><?= icone('ajouter') ?> Ajouter une intervention</a>
    </div>
</div>

<div class="tableau">
<table>
    <tr><th>Date</th><th>Intervention</th><th>Statut</th><th>Coût</th><th>Actions</th></tr>
    <?php if (empty($interventions)): ?>
        <tr><td colspan="5" class="vide">Aucune intervention pour cette parcelle.</td></tr>
    <?php endif; ?>
    <?php foreach ($interventions as $i): ?>
        <tr>
            <td class="nowrap"><?= date('d/m/Y', strtotime($i['date_intervention'])) ?></td>
            <td><strong><?= ucfirst(htmlspecialchars($i['type_intervention'])) ?></strong>
                <span class="sous-texte"><?= htmlspecialchars($i['description']) ?></span></td>
            <td><span class="badge <?= $i['statut'] === 'planifiée' ? (InterventionC::enRetard($i) ? 'badge-terre' : 'badge-admin') : '' ?>">
                <?= InterventionC::enRetard($i) ? 'en retard' : htmlspecialchars($i['statut']) ?></span></td>
            <td class="nowrap"><?= number_format($i['cout'], 0, ',', ' ') ?> DT</td>
            <td>
                <a class="action" href="formIntervention.php?id=<?= $i['id_intervention'] ?>"><?= icone('modifier') ?> Modifier</a>
                <form method="POST" action="supprimerIntervention.php" class="en-ligne" onsubmit="return confirm('Supprimer cette intervention ?')">
                    <?= champCsrf() ?>
                    <input type="hidden" name="id" value="<?= $i['id_intervention'] ?>">
                    <button type="submit" class="action supprimer"><?= icone('supprimer') ?> Supprimer</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
</table>
</div>
<?php require '../layout/bas.php'; ?>
