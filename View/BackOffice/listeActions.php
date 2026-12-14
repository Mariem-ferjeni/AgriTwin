<?php
// READ (Back Office) : toutes les actions agricoles (JOIN observation + parcelle + propriétaire) + filtres
require_once '../../session.php';
require_once '../../Controller/ObservationC.php';
require_once '../../Controller/ActionAgricoleC.php';
exigerAdmin();

$filtreObservation = (int) ($_GET['observation'] ?? 0);
$filtreStatut = $_GET['statut'] ?? '';
$liste = (new ActionAgricoleC())->listeActions(null, $filtreObservation, $filtreStatut);
$observations = (new ObservationC())->listeObservations();

$compte = ['planifiée' => 0, 'en cours' => 0, 'terminée' => 0];
$enRetard = 0;
foreach ($liste as $a) {
    $compte[$a['statut']]++;
    if (ActionAgricoleC::enRetard($a)) {
        $enRetard++;
    }
}

$titre = 'Actions agricoles';
$pageActive = 'actions';
require '../layout/back_haut.php';
?>
<div class="entete-section">
    <div>
        <h2>Journal de bord — actions agricoles</h2>
        <p>Ce qui a été décidé après chaque observation, et où en est chaque action.</p>
    </div>
    <a class="bouton" href="formAction.php<?= $filtreObservation > 0 ? '?observation=' . $filtreObservation : '' ?>"><?= icone('ajouter') ?> Ajouter une action</a>
</div>

<div class="stats">
    <div class="stat"><div class="stat-icone"><?= icone('calendrier') ?></div>
        <div><strong><?= $compte['planifiée'] ?></strong><span>Planifiées<?= $enRetard ? ' · ' . $enRetard . ' en retard' : '' ?></span></div></div>
    <div class="stat"><div class="stat-icone"><?= icone('intervention') ?></div>
        <div><strong><?= $compte['en cours'] ?></strong><span>En cours</span></div></div>
    <div class="stat"><div class="stat-icone"><?= icone('action') ?></div>
        <div><strong><?= $compte['terminée'] ?></strong><span>Terminées</span></div></div>
</div>

<form class="filtres" method="GET">
    <select name="observation">
        <option value="0">Toutes les observations</option>
        <?php foreach ($observations as $o): ?>
            <option value="<?= $o['id_observation'] ?>" <?= $o['id_observation'] == $filtreObservation ? 'selected' : '' ?>><?= htmlspecialchars($o['titre'] . ' (' . $o['parcelle_nom'] . ')') ?></option>
        <?php endforeach; ?>
    </select>
    <select name="statut">
        <option value="">Tous les statuts</option>
        <?php foreach (ActionAgricoleC::STATUTS as $s): ?>
            <option value="<?= htmlspecialchars($s) ?>" <?= $s === $filtreStatut ? 'selected' : '' ?>><?= ucfirst(htmlspecialchars($s)) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit">Filtrer</button>
    <?php if ($filtreObservation > 0 || $filtreStatut !== ''): ?><a class="action" href="listeActions.php">Effacer</a><?php endif; ?>
</form>

<div class="tableau">
<table>
    <tr><th>Date</th><th>Action</th><th>Observation</th><th>Parcelle</th><th>Statut</th><th></th></tr>
    <?php if (empty($liste)): ?>
        <tr><td colspan="6" class="vide">Aucune action.</td></tr>
    <?php endif; ?>
    <?php foreach ($liste as $a): ?>
        <tr>
            <td class="nowrap"><?= date('d/m/Y', strtotime($a['date_action'])) ?></td>
            <td><strong><?= htmlspecialchars($a['nom_action']) ?></strong>
                <span class="sous-texte"><?= htmlspecialchars($a['description']) ?></span></td>
            <td><?= htmlspecialchars($a['observation_titre']) ?>
                <span class="sous-texte">observée le <?= date('d/m/Y', strtotime($a['date_observation'])) ?></span></td>
            <td><?= htmlspecialchars($a['parcelle_nom']) ?>
                <span class="sous-texte"><?= htmlspecialchars($a['proprietaire_nom'] . ' ' . $a['proprietaire_prenom']) ?></span></td>
            <td><span class="badge <?= ActionAgricoleC::classeStatut($a) ?>"><?= ActionAgricoleC::enRetard($a) ? 'en retard' : $a['statut'] ?></span></td>
            <td>
                <a class="action" href="formAction.php?id=<?= $a['id_action'] ?>"><?= icone('modifier') ?> Modifier</a>
                <form method="POST" action="supprimerAction.php" class="en-ligne" onsubmit="return confirm('Supprimer cette action ?')">
                    <?= champCsrf() ?>
                    <input type="hidden" name="id" value="<?= $a['id_action'] ?>">
                    <button type="submit" class="action supprimer" title="Supprimer"><?= icone('supprimer') ?></button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
</table>
</div>
<?php require '../layout/bas.php'; ?>
