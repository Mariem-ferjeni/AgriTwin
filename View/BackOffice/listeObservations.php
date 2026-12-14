<?php
// READ (Back Office) : toutes les observations (JOIN parcelle + exploitation + propriétaire) + filtres
require_once '../../session.php';
require_once '../../Controller/ParcelleC.php';
require_once '../../Controller/ObservationC.php';
exigerAdmin();

$filtreParcelle = (int) ($_GET['parcelle'] ?? 0);
$filtreType = $_GET['type'] ?? '';
$filtreGravite = $_GET['gravite'] ?? '';
$liste = (new ObservationC())->listeObservations(null, $filtreParcelle, $filtreType, $filtreGravite);
$parcelles = (new ParcelleC())->listeParcelles();

$aTraiter = 0;
$graves = 0;
foreach ($liste as $o) {
    if (ObservationC::etat($o) === 'à traiter') {
        $aTraiter++;
    }
    if ($o['gravite'] === 'élevée') {
        $graves++;
    }
}

$titre = 'Observations';
$pageActive = 'observations';
require '../layout/back_haut.php';
?>
<div class="entete-section">
    <div>
        <h2>Journal de bord — observations</h2>
        <p>Maladies, sécheresse, ravageurs… notés sur les parcelles, avec leur état de traitement.</p>
    </div>
    <a class="bouton" href="formObservation.php"><?= icone('ajouter') ?> Ajouter une observation</a>
</div>

<div class="stats">
    <div class="stat"><div class="stat-icone"><?= icone('observation') ?></div>
        <div><strong><?= count($liste) ?></strong><span>Observations</span></div></div>
    <div class="stat"><div class="stat-icone"><?= icone('chercher') ?></div>
        <div><strong><?= $aTraiter ?></strong><span>À traiter (sans action)</span></div></div>
    <div class="stat"><div class="stat-icone"><?= icone('humidite') ?></div>
        <div><strong><?= $graves ?></strong><span>Gravité élevée</span></div></div>
</div>

<form class="filtres" method="GET">
    <select name="parcelle">
        <option value="0">Toutes les parcelles</option>
        <?php foreach ($parcelles as $p): ?>
            <option value="<?= $p['id_parcelle'] ?>" <?= $p['id_parcelle'] == $filtreParcelle ? 'selected' : '' ?>><?= htmlspecialchars($p['nom'] . ' — ' . $p['exploitation_nom']) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="type">
        <option value="">Tous les types</option>
        <?php foreach (ObservationC::TYPES as $t): ?>
            <option value="<?= htmlspecialchars($t) ?>" <?= $t === $filtreType ? 'selected' : '' ?>><?= ucfirst(htmlspecialchars($t)) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="gravite">
        <option value="">Toutes les gravités</option>
        <?php foreach (ObservationC::GRAVITES as $g): ?>
            <option value="<?= htmlspecialchars($g) ?>" <?= $g === $filtreGravite ? 'selected' : '' ?>><?= ucfirst(htmlspecialchars($g)) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit">Filtrer</button>
    <?php if ($filtreParcelle > 0 || $filtreType !== '' || $filtreGravite !== ''): ?><a class="action" href="listeObservations.php">Effacer</a><?php endif; ?>
</form>

<div class="tableau">
<table>
    <tr><th>Date</th><th>Observation</th><th>Parcelle</th><th>Propriétaire</th><th>Gravité</th><th>Actions</th><th></th></tr>
    <?php if (empty($liste)): ?>
        <tr><td colspan="7" class="vide">Aucune observation.</td></tr>
    <?php endif; ?>
    <?php foreach ($liste as $o): $etat = ObservationC::etat($o); ?>
        <tr>
            <td class="nowrap"><?= date('d/m/Y', strtotime($o['date_observation'])) ?></td>
            <td><div class="cellule-photo"><img class="vignette" src="<?= ObservationC::urlPhoto($o) ?>" alt="">
                <div><strong><?= htmlspecialchars($o['titre']) ?></strong>
                <span class="sous-texte"><?= htmlspecialchars($o['type_observation']) ?></span></div></div></td>
            <td><?= htmlspecialchars($o['parcelle_nom']) ?><span class="sous-texte"><?= htmlspecialchars($o['exploitation_nom']) ?></span></td>
            <td><?= htmlspecialchars($o['proprietaire_nom'] . ' ' . $o['proprietaire_prenom']) ?></td>
            <td><span class="badge <?= ObservationC::classeGravite($o['gravite']) ?>"><?= $o['gravite'] ?></span></td>
            <td class="nowrap"><a href="listeActions.php?observation=<?= $o['id_observation'] ?>"><?= $o['nb_terminees'] ?>/<?= $o['nb_actions'] ?> terminée(s)</a>
                <span class="sous-texte"><span class="badge <?= ObservationC::classeEtat($etat) ?>"><?= $etat ?></span></span></td>
            <td>
                <a class="action" href="formObservation.php?id=<?= $o['id_observation'] ?>"><?= icone('modifier') ?> Modifier</a>
                <form method="POST" action="supprimerObservation.php" class="en-ligne" onsubmit="return confirm('Supprimer cette observation et ses <?= $o['nb_actions'] ?> action(s) ?')">
                    <?= champCsrf() ?>
                    <input type="hidden" name="id" value="<?= $o['id_observation'] ?>">
                    <button type="submit" class="action supprimer" title="Supprimer"><?= icone('supprimer') ?></button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
</table>
</div>
<?php require '../layout/bas.php'; ?>
