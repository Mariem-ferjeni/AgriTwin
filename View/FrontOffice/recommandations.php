<?php
// READ (Front Office) : semences conseillées pour une parcelle (classement par adaptabilité)
// + les recommandations enregistrées de l'agriculteur connecté.
require_once '../../session.php';
require_once '../../Controller/RecommandationSemenceC.php';
require_once '../../Controller/ParcelleC.php';
exigerAgriculteur();

$rc = new RecommandationSemenceC();
$pc = new ParcelleC();
$parcelles = $pc->listeParcelles($_SESSION['id']);
$idParcelle = (int) ($_GET['parcelle'] ?? ($parcelles[0]['id_parcelle'] ?? 0));
$parcelle = $pc->getParcelle($idParcelle, $_SESSION['id']);      // règle RS1 : seulement SES parcelles
$classement = $parcelle ? $rc->classementPourParcelle($parcelle) : [];
$mesRecos = $rc->listeRecommandations($_SESSION['id']);

$acceptees = 0;
foreach ($mesRecos as $r) {
    if ($r['statut'] === 'acceptée') {
        $acceptees++;
    }
}

$titre = 'Semences';
$pageActive = 'semences';
require '../layout/front_haut.php';
?>
<section class="bandeau">
    <img class="bandeau-photo" src="../assets/images/mains.jpg" alt="">
    <?= videoFond('../assets/videos/mains.mp4', 'bandeau-photo') ?>
    <h1>Semences</h1>
    <p>Quelle semence convient à chaque parcelle ? AgriTwin compare le sol de la parcelle et la résistance à la sécheresse de chaque variété.</p>
</section>

<div class="stats">
    <div class="stat"><div class="stat-icone"><?= icone('semence') ?></div>
        <div><strong><?= count($mesRecos) ?></strong><span>Recommandations enregistrées</span></div></div>
    <div class="stat"><div class="stat-icone"><?= icone('culture') ?></div>
        <div><strong><?= $acceptees ?></strong><span>Semences acceptées</span></div></div>
    <div class="stat"><div class="stat-icone"><?= icone('categorie') ?></div>
        <div><strong><a href="semences.php">Voir le catalogue</a></strong><span>Toutes les semences</span></div></div>
</div>

<?php if (empty($parcelles)): ?>
    <p class="carte vide">Créez d'abord une <a href="formParcelle.php">parcelle</a> pour obtenir des recommandations.</p>
<?php else: ?>
<div class="entete-section">
    <div>
        <h2>Semences conseillées</h2>
        <p>Classées de la plus adaptée à la moins adaptée pour la parcelle choisie.</p>
    </div>
</div>
<form class="filtres" method="GET">
    <select name="parcelle" onchange="this.form.submit()">
        <?php foreach ($parcelles as $p): ?>
            <option value="<?= $p['id_parcelle'] ?>" <?= $p['id_parcelle'] == $idParcelle ? 'selected' : '' ?>>
                <?= htmlspecialchars($p['nom'] . ' — sol ' . $p['type_sol']) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <noscript><button type="submit">Afficher</button></noscript>
</form>

<div class="grille-cartes espace-bas">
    <?php foreach ($classement as $rang => $se): [$libelle, $classe] = SemenceC::libelleNiveau($se['score']); ?>
        <article class="carte-element">
            <div class="carte-element-haut" style="background-image: url('<?= imageCulture($se['nom']) ?>')">
                <?= videoFond(videoCulture($se['nom']), 'video-carte') ?>
                <span class="badge <?= $classe ?>"><?= $libelle ?></span>
                <?php if ($rang === 0): ?><span class="badge badge-meilleur">★ Meilleur choix</span><?php endif; ?>
            </div>
            <div class="carte-element-corps">
                <h3><?= htmlspecialchars($se['nom']) ?> <small class="muted"><?= htmlspecialchars($se['variete']) ?></small></h3>
                <div class="facteur-titre"><span class="muted">Adaptabilité</span><strong><?= $se['score'] ?> / 100</strong></div>
                <div class="progression"><span style="width: <?= $se['score'] ?>%"></span></div>
                <!-- Bonus : détail du calcul du score -->
                <p class="detail-score">Sol <?= $se['detail']['sol'] === 60 ? 'adapté' : 'non adapté' ?> : <strong>+<?= $se['detail']['sol'] ?></strong>
                    · Sécheresse : <strong>+<?= $se['detail']['secheresse'] ?></strong></p>
                <ul class="infos">
                    <li><?= icone('sol') ?> Sols : <?= htmlspecialchars(str_replace(',', ', ', $se['sols_adaptes'])) ?>
                        <?= in_array($parcelle['type_sol'], explode(',', $se['sols_adaptes']), true) ? '✔' : '✘' ?></li>
                    <li><?= icone('pluie') ?> Sécheresse : <span class="etoiles"><?= str_repeat('★', $se['resistance_secheresse']) ?><span><?= str_repeat('★', 5 - $se['resistance_secheresse']) ?></span></span></li>
                    <?php if ($se['besoins_traitement'] !== ''): ?>
                        <li><?= icone('intervention') ?> <?= htmlspecialchars($se['besoins_traitement']) ?></li>
                    <?php endif; ?>
                </ul>
            </div>
            <div class="carte-element-pied">
                <?php if ($se['id_recommandation']): ?>
                    <span class="badge">Déjà enregistrée · <?= htmlspecialchars($se['statut']) ?></span>
                <?php else: ?>
                    <!-- CREATE : enregistre la recommandation (statut « proposée ») -->
                    <form method="POST" action="ajouterRecommandation.php" class="en-ligne">
                        <?= champCsrf() ?>
                        <input type="hidden" name="id_parcelle" value="<?= $idParcelle ?>">
                        <input type="hidden" name="id_semence" value="<?= $se['id_semence'] ?>">
                        <button type="submit" class="action"><?= icone('ajouter') ?> Enregistrer</button>
                    </form>
                <?php endif; ?>
            </div>
        </article>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<div class="entete-section">
    <div>
        <h2>Mes recommandations</h2>
        <p>Acceptez ou refusez chaque semence. Une semence peu adaptée (moins de 50/100) ne peut pas être acceptée.</p>
    </div>
    <a class="bouton" href="formRecommandation.php"><?= icone('ajouter') ?> Ajouter</a>
</div>
<div class="tableau">
<table>
    <tr><th>Semence</th><th>Parcelle</th><th>Adaptabilité</th><th>Statut</th><th>Commentaire</th><th>Actions</th></tr>
    <?php if (empty($mesRecos)): ?>
        <tr><td colspan="6" class="vide">Aucune recommandation enregistrée.</td></tr>
    <?php endif; ?>
    <?php foreach ($mesRecos as $r): [$libelle, $classe] = SemenceC::libelleNiveau($r['niveau_adaptabilite']); ?>
        <tr>
            <td><img class="vignette" src="<?= imageCulture($r['semence_nom']) ?>" alt=""><strong><?= htmlspecialchars($r['semence_nom']) ?></strong>
                <span class="sous-texte"><?= htmlspecialchars($r['variete']) ?></span></td>
            <td><?= htmlspecialchars($r['parcelle_nom']) ?><span class="sous-texte">sol <?= htmlspecialchars($r['type_sol']) ?></span></td>
            <td class="nowrap"><strong><?= $r['niveau_adaptabilite'] ?></strong>/100 <span class="badge <?= $classe ?>"><?= $libelle ?></span></td>
            <td><span class="badge <?= $r['statut'] === 'refusée' ? 'badge-terre' : ($r['statut'] === 'proposée' ? 'badge-admin' : '') ?>"><?= htmlspecialchars($r['statut']) ?></span></td>
            <td><?= htmlspecialchars($r['commentaire']) ?></td>
            <td>
                <a class="action" href="formRecommandation.php?id=<?= $r['id_recommandation'] ?>"><?= icone('modifier') ?> Modifier</a>
                <form method="POST" action="supprimerRecommandation.php" class="en-ligne" onsubmit="return confirm('Supprimer cette recommandation ?')">
                    <?= champCsrf() ?>
                    <input type="hidden" name="id" value="<?= $r['id_recommandation'] ?>">
                    <button type="submit" class="action supprimer" title="Supprimer"><?= icone('supprimer') ?></button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
</table>
</div>
<?php require '../layout/bas.php'; ?>
