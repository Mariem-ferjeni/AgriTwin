<?php
// READ (Back Office) : toutes les interventions (JOIN parcelle + exploitation + utilisateur) + filtres
require_once '../../session.php';
require_once '../../Controller/ParcelleC.php';
require_once '../../Controller/InterventionC.php';
exigerAdmin();

$pc = new ParcelleC();
$ic = new InterventionC();
$filtreParcelle = (int) ($_GET['parcelle'] ?? 0);
$filtreStatut = $_GET['statut'] ?? '';
$liste = $ic->listeInterventions($filtreParcelle, null, $filtreStatut);
$parcelles = $pc->listeParcelles();

$coutTotal = 0;
$aVenir = 0;
foreach ($liste as $i) {
    $coutTotal += $i['cout'];
    if ($i['statut'] === 'planifiée') {
        $aVenir++;
    }
}

$titre = 'Interventions';
$pageActive = 'interventions';
require '../layout/back_haut.php';
?>
<div class="entete-section">
    <div>
        <h2>Interventions agricoles</h2>
        <p>Labour, semis, irrigation, traitements, récoltes… réalisés ou planifiés sur les parcelles.</p>
    </div>
    <a class="bouton" href="formIntervention.php<?= $filtreParcelle > 0 ? '?parcelle=' . $filtreParcelle : '' ?>"><?= icone('ajouter') ?> Ajouter une intervention</a>
</div>

<div class="stats">
    <div class="stat"><div class="stat-icone"><?= icone('intervention') ?></div>
        <div><strong><?= count($liste) ?></strong><span>Interventions</span></div></div>
    <div class="stat"><div class="stat-icone"><?= icone('argent') ?></div>
        <div><strong><?= number_format($coutTotal, 0, ',', ' ') ?> DT</strong><span>Coût total</span></div></div>
    <div class="stat"><div class="stat-icone"><?= icone('calendrier') ?></div>
        <div><strong><?= $aVenir ?></strong><span>Planifiées</span></div></div>
</div>

<form class="filtres" method="GET">
    <select name="parcelle">
        <option value="0">Toutes les parcelles</option>
        <?php foreach ($parcelles as $p): ?>
            <option value="<?= $p['id_parcelle'] ?>" <?= $p['id_parcelle'] == $filtreParcelle ? 'selected' : '' ?>>
                <?= htmlspecialchars($p['nom'] . ' — ' . $p['exploitation_nom']) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <select name="statut">
        <option value="">Tous les statuts</option>
        <?php foreach (InterventionC::STATUTS as $s): ?>
            <option value="<?= htmlspecialchars($s) ?>" <?= $s === $filtreStatut ? 'selected' : '' ?>><?= ucfirst(htmlspecialchars($s)) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit">Filtrer</button>
    <?php if ($filtreParcelle > 0 || $filtreStatut !== ''): ?><a class="action" href="listeInterventions.php">Effacer</a><?php endif; ?>
</form>

<div class="tableau">
<table>
    <tr><th>Date</th><th>Intervention</th><th>Parcelle</th><th>Propriétaire</th><th>Statut</th><th>Coût</th><th>Actions</th></tr>
    <?php if (empty($liste)): ?>
        <tr><td colspan="7" class="vide">Aucune intervention.</td></tr>
    <?php endif; ?>
    <?php foreach ($liste as $i): ?>
        <tr>
            <td class="nowrap"><?= date('d/m/Y', strtotime($i['date_intervention'])) ?></td>
            <td><strong><?= ucfirst(htmlspecialchars($i['type_intervention'])) ?></strong>
                <span class="sous-texte"><?= htmlspecialchars($i['description']) ?></span></td>
            <td><?= htmlspecialchars($i['parcelle_nom']) ?>
                <span class="sous-texte"><?= htmlspecialchars($i['exploitation_nom']) ?></span></td>
            <td><?= htmlspecialchars($i['proprietaire_nom'] . ' ' . $i['proprietaire_prenom']) ?></td>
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
