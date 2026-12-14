<?php
// READ (Front Office) : les parcelles de l'agriculteur connecté, avec recherche et filtres
require_once '../../session.php';
require_once '../../Controller/ParcelleC.php';
require_once '../../Controller/PlantationC.php';
exigerAgriculteur();

$pc = new ParcelleC();
$recherche = trim($_GET['recherche'] ?? '');
$filtreExploitation = (int) ($_GET['exploitation'] ?? 0);
$filtreSol = $_GET['sol'] ?? '';

// Règle 1 : l'agriculteur ne voit que les parcelles de SES exploitations
$liste = $pc->listeParcelles($_SESSION['id'], $recherche, $filtreExploitation, $filtreSol);
$exploitations = $pc->occupationExploitations($_SESSION['id']);
$plc = new PlantationC();
$principales = $plc->culturesPrincipales($_SESSION['id']);   // culture principale -> photo de la carte

// Statistiques
$surface = 0;
$nbInterventions = 0;
foreach ($liste as $p) {
    $surface += $p['superficie'];
    $nbInterventions += $p['nb_interventions'];
}

$titre = 'Mes parcelles';
$pageActive = 'parcelles';
require '../layout/front_haut.php';
?>
<section class="bandeau">
    <img class="bandeau-photo" src="../assets/images/tracteur.jpg" alt="">
    <?= videoFond('../assets/videos/tracteur.mp4', 'bandeau-photo') ?>
    <h1>Mes parcelles</h1>
    <p>Découpez vos exploitations en parcelles et suivez les interventions faites sur chacune.</p>
</section>

<div class="stats">
    <div class="stat"><div class="stat-icone"><?= icone('parcelle') ?></div>
        <div><strong><?= count($liste) ?></strong><span>Parcelles</span></div></div>
    <div class="stat"><div class="stat-icone"><?= icone('sol') ?></div>
        <div><strong><?= number_format($surface, 2, ',', ' ') ?> ha</strong><span>Surface cultivable</span></div></div>
    <div class="stat"><div class="stat-icone"><?= icone('intervention') ?></div>
        <div><strong><?= $nbInterventions ?></strong><span>Interventions</span></div></div>
</div>

<?php if (!empty($exploitations)): ?>
<div class="carte occupation">
    <h3>Occupation de mes exploitations</h3>
    <?php foreach ($exploitations as $e):
        $pourcent = min(100, round($e['superficie_utilisee'] / $e['superficie_totale'] * 100)); ?>
        <div class="occupation-ligne">
            <span><strong><?= htmlspecialchars($e['nom']) ?></strong> · <?= $e['nb_parcelles'] ?> parcelle(s)</span>
            <span class="muted"><?= number_format($e['superficie_utilisee'], 2, ',', ' ') ?> / <?= number_format($e['superficie_totale'], 2, ',', ' ') ?> ha</span>
        </div>
        <div class="progression"><span style="width: <?= $pourcent ?>%"></span></div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<div class="entete-section">
    <div>
        <h2>Liste des parcelles</h2>
        <p>Cliquez sur « Voir » pour consulter les interventions et cultures d'une parcelle.</p>
    </div>
    <a class="bouton" href="formParcelle.php"><?= icone('ajouter') ?> Nouvelle parcelle</a>
</div>

<form class="filtres" method="GET">
    <div class="champ-recherche">
        <?= icone('chercher') ?>
        <input type="text" name="recherche" value="<?= htmlspecialchars($recherche) ?>" placeholder="Rechercher par nom ou localisation…">
    </div>
    <select name="exploitation">
        <option value="0">Toutes les exploitations</option>
        <?php foreach ($exploitations as $e): ?>
            <option value="<?= $e['id_exploitation'] ?>" <?= $e['id_exploitation'] == $filtreExploitation ? 'selected' : '' ?>><?= htmlspecialchars($e['nom']) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="sol">
        <option value="">Tous les sols</option>
        <?php foreach (ParcelleC::TYPES_SOL as $sol): ?>
            <option value="<?= $sol ?>" <?= $sol === $filtreSol ? 'selected' : '' ?>><?= ucfirst($sol) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit">Filtrer</button>
    <?php if ($recherche !== '' || $filtreExploitation > 0 || $filtreSol !== ''): ?>
        <a class="action" href="mesParcelles.php">Effacer</a>
    <?php endif; ?>
</form>

<?php require '../partials/carte_parcelles.php'; ?>

<?php if (empty($liste)): ?>
    <p class="carte vide">Aucune parcelle trouvée.</p>
<?php else: ?>
<div class="grille-cartes">
    <?php foreach ($liste as $p): ?>
        <article class="carte-element">
            <?php $culture = $principales['parcelle'][$p['id_parcelle']] ?? ''; ?>
            <div class="carte-element-haut" style="background-image: url('<?= imageCulture($culture) ?>')">
                <?= videoFond(videoCulture($culture), 'video-carte') ?>
                <span class="badge badge-terre"><?= ucfirst(htmlspecialchars($p['type_sol'])) ?></span>
            </div>
            <div class="carte-element-corps">
                <h3><?= htmlspecialchars($p['nom']) ?></h3>
                <ul class="infos">
                    <li><?= icone('exploitation') ?> <?= htmlspecialchars($p['exploitation_nom']) ?></li>
                    <li><?= icone('lieu') ?> <?= htmlspecialchars($p['localisation']) ?></li>
                    <li><?= icone('sol') ?> <?= number_format($p['superficie'], 2, ',', ' ') ?> ha</li>
                    <li><?= icone('culture') ?> <?= $culture !== '' ? htmlspecialchars($culture) : 'Aucune culture plantée' ?></li>
                    <li><?= icone('intervention') ?> <?= $p['nb_interventions'] ?> intervention(s)</li>
                </ul>
            </div>
            <div class="carte-element-pied">
                <a class="action" href="parcelle.php?id=<?= $p['id_parcelle'] ?>"><?= icone('voir') ?> Voir</a>
                <a class="action" href="formParcelle.php?id=<?= $p['id_parcelle'] ?>"><?= icone('modifier') ?> Modifier</a>
                <form method="POST" action="supprimerParcelle.php" class="en-ligne"
                      onsubmit="return confirm('Supprimer cette parcelle, ses <?= $p['nb_interventions'] ?> intervention(s) et ses plantations ?')">
                    <?= champCsrf() ?>
                    <input type="hidden" name="id" value="<?= $p['id_parcelle'] ?>">
                    <button type="submit" class="action supprimer"><?= icone('supprimer') ?></button>
                </form>
            </div>
        </article>
    <?php endforeach; ?>
</div>
<?php endif; ?>
<?php require '../layout/bas.php'; ?>
