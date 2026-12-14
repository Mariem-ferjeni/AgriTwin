<?php
// READ (Back Office) : toutes les recommandations (JOIN semence, parcelle, exploitation, utilisateur) + filtres
require_once '../../session.php';
require_once '../../Controller/RecommandationSemenceC.php';
exigerAdmin();

$rc = new RecommandationSemenceC();
$filtreStatut = $_GET['statut'] ?? '';
$filtreSemence = (int) ($_GET['semence'] ?? 0);
$liste = $rc->listeRecommandations(null, 0, $filtreStatut, $filtreSemence);

$acceptees = 0;
$moyenne = 0;
foreach ($liste as $r) {
    $moyenne += $r['niveau_adaptabilite'];
    if ($r['statut'] === 'acceptée') {
        $acceptees++;
    }
}
$moyenne = count($liste) > 0 ? round($moyenne / count($liste)) : 0;

$titre = 'Recommandations';
$pageActive = 'recommandations';
require '../layout/back_haut.php';
?>
<div class="entete-section">
    <div>
        <h2>Recommandations de semences</h2>
        <p>Semences conseillées pour chaque parcelle, avec leur niveau d'adaptabilité au sol.</p>
    </div>
    <a class="bouton" href="formRecommandation.php"><?= icone('ajouter') ?> Ajouter une recommandation</a>
</div>

<div class="stats">
    <div class="stat"><div class="stat-icone"><?= icone('semence') ?></div>
        <div><strong><?= count($liste) ?></strong><span>Recommandations</span></div></div>
    <div class="stat"><div class="stat-icone"><?= icone('etoile') ?></div>
        <div><strong><?= $moyenne ?> / 100</strong><span>Adaptabilité moyenne</span></div></div>
    <div class="stat"><div class="stat-icone"><?= icone('culture') ?></div>
        <div><strong><?= $acceptees ?></strong><span>Acceptées</span></div></div>
</div>

<form class="filtres" method="GET">
    <select name="statut">
        <option value="">Tous les statuts</option>
        <?php foreach (RecommandationSemenceC::STATUTS as $st): ?>
            <option value="<?= htmlspecialchars($st) ?>" <?= $st === $filtreStatut ? 'selected' : '' ?>><?= ucfirst(htmlspecialchars($st)) ?></option>
        <?php endforeach; ?>
    </select>
    <?php if ($filtreSemence > 0): ?><input type="hidden" name="semence" value="<?= $filtreSemence ?>"><?php endif; ?>
    <button type="submit">Filtrer</button>
    <?php if ($filtreStatut !== '' || $filtreSemence > 0): ?><a class="action" href="listeRecommandations.php">Effacer</a><?php endif; ?>
</form>

<div class="tableau">
<table>
    <tr><th>Semence</th><th>Parcelle</th><th>Propriétaire</th><th>Adaptabilité</th><th>Statut</th><th>Actions</th></tr>
    <?php if (empty($liste)): ?>
        <tr><td colspan="6" class="vide">Aucune recommandation.</td></tr>
    <?php endif; ?>
    <?php foreach ($liste as $r): [$libelle, $classe] = SemenceC::libelleNiveau($r['niveau_adaptabilite']); ?>
        <tr>
            <td><div class="cellule-photo"><img class="vignette" src="<?= imageCulture($r['semence_nom']) ?>" alt="">
                <div><strong><?= htmlspecialchars($r['semence_nom']) ?></strong>
                <span class="sous-texte">variété <?= htmlspecialchars($r['variete']) ?></span></div></div></td>
            <td><?= htmlspecialchars($r['parcelle_nom']) ?>
                <span class="sous-texte">sol <?= htmlspecialchars($r['type_sol']) ?></span></td>
            <td><?= htmlspecialchars($r['proprietaire_prenom'] . ' ' . $r['proprietaire_nom']) ?></td>
            <td class="nowrap"><strong><?= $r['niveau_adaptabilite'] ?></strong>/100 <span class="badge <?= $classe ?>"><?= $libelle ?></span></td>
            <td><span class="badge <?= $r['statut'] === 'refusée' ? 'badge-terre' : ($r['statut'] === 'proposée' ? 'badge-admin' : '') ?>"><?= htmlspecialchars($r['statut']) ?></span></td>
            <td>
                <a class="action" href="formRecommandation.php?id=<?= $r['id_recommandation'] ?>"><?= icone('modifier') ?> Modifier</a>
                <form method="POST" action="supprimerRecommandation.php" class="en-ligne" onsubmit="return confirm('Supprimer cette recommandation ?')">
                    <?= champCsrf() ?>
                    <input type="hidden" name="id" value="<?= $r['id_recommandation'] ?>">
                    <button type="submit" class="action supprimer"><?= icone('supprimer') ?> Supprimer</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
</table>
</div>
<?php require '../layout/bas.php'; ?>
