<?php
// READ (Front Office) : les plantations des parcelles de l'agriculteur connecté
require_once '../../session.php';
require_once '../../Controller/PlantationC.php';
require_once '../../Controller/CategorieCultureC.php';
require_once '../../Controller/RechercheC.php';
exigerAgriculteur();

$plc = new PlantationC();
$kc = new CategorieCultureC();
$filtreCategorie = (int) ($_GET['categorie'] ?? 0);
// Règle PL1 : seulement les plantations de SES parcelles
$liste = $plc->listePlantations($_SESSION['id'], 0, $filtreCategorie);
$recherche = RechercheC::saisie();
$liste = RechercheC::filtrer($liste, ['culture_nom', 'variete', 'nom_categorie', 'parcelle_nom', 'exploitation_nom'], $recherche);
$categories = $kc->listeCategories();

$surface = 0;
$pretes = 0;
$planifiees = 0;
foreach ($liste as $pl) {
    $surface += $pl['superficie'];
    $statut = PlantationC::statut($pl['date_recolte'], $pl['date_plantation']);
    if ($statut === 'Prête à récolter') {
        $pretes++;
    } elseif ($statut === 'Planifiée') {
        $planifiees++;
    }
}

$titre = 'Mes plantations';
$pageActive = 'plantations';
require '../layout/front_haut.php';
?>
<section class="bandeau">
    <img class="bandeau-photo" src="../assets/images/mains.jpg" alt="">
    <?= videoFond('../assets/videos/mains.mp4', 'bandeau-photo') ?>
    <h1>Mes plantations</h1>
    <p>Suivez ce qui pousse sur vos parcelles et la date de récolte prévue de chaque culture.</p>
</section>

<div class="stats">
    <div class="stat"><div class="stat-icone"><?= icone('culture') ?></div>
        <div><strong><?= count($liste) ?></strong><span>Plantations</span></div></div>
    <div class="stat"><div class="stat-icone"><?= icone('sol') ?></div>
        <div><strong><?= number_format($surface, 2, ',', ' ') ?> ha</strong><span>Surface plantée</span></div></div>
    <div class="stat"><div class="stat-icone"><?= icone('calendrier') ?></div>
        <div><strong><?= $pretes ?></strong><span>Prêtes à récolter</span></div></div>
    <div class="stat"><div class="stat-icone"><?= icone('cloche') ?></div>
        <div><strong><?= $planifiees ?></strong><span>Planifiées</span></div></div>
</div>

<div class="entete-section">
    <div>
        <h2>Cultures en place</h2>
        <p>La barre montre l'avancement du cycle (de la plantation à la récolte).</p>
    </div>
    <div class="actions-page">
        <a class="bouton bouton-clair" href="calendrier.php"><?= icone('calendrier') ?> Calendrier</a>
        <a class="bouton bouton-clair" href="catalogue.php"><?= icone('categorie') ?> Catalogue des cultures</a>
        <a class="bouton" href="formPlantation.php"><?= icone('ajouter') ?> Nouvelle plantation</a>
    </div>
</div>

<form class="filtres" method="GET">
    <div class="champ-recherche">
        <?= icone('chercher') ?>
        <input type="text" name="recherche" value="<?= htmlspecialchars($recherche) ?>" maxlength="100" placeholder="Culture, variété, parcelle…">
    </div>
    <select name="categorie">
        <option value="0">Toutes les catégories</option>
        <?php foreach ($categories as $k): ?>
            <option value="<?= $k['id_categorie'] ?>" <?= $k['id_categorie'] == $filtreCategorie ? 'selected' : '' ?>><?= htmlspecialchars($k['nom_categorie']) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit">Filtrer</button>
    <?php if ($filtreCategorie > 0 || $recherche !== ''): ?><a class="action" href="mesPlantations.php">Effacer</a><?php endif; ?>
</form>

<?php if (empty($liste) && ($filtreCategorie > 0 || $recherche !== '')): ?>
    <p class="carte vide">Aucune plantation ne correspond à votre recherche.</p>
<?php elseif (empty($liste)): ?>
    <p class="carte vide">Aucune plantation. Choisissez une culture dans le <a href="catalogue.php">catalogue</a>.</p>
<?php else: ?>
<div class="grille-cartes">
    <?php foreach ($liste as $pl):
        // Avancement du cycle en % : jours écoulés depuis la plantation / durée du cycle
        $jours = (time() - strtotime($pl['date_plantation'])) / 86400;
        $avancement = min(100, max(0, round($jours / $pl['duree_cycle'] * 100)));
        $statut = PlantationC::statut($pl['date_recolte'], $pl['date_plantation']); ?>
        <article class="carte-element">
            <div class="carte-element-haut" style="background-image: url('<?= imageCulture($pl['culture_nom']) ?>')">
                <?= videoFond(videoCulture($pl['culture_nom']), 'video-carte') ?>
                <span class="badge <?= PlantationC::classeStatut($statut) ?>"><?= $statut ?></span>
            </div>
            <div class="carte-element-corps">
                <h3><?= htmlspecialchars($pl['culture_nom']) ?> <small class="muted"><?= htmlspecialchars($pl['variete']) ?></small></h3>
                <ul class="infos">
                    <li><?= icone('parcelle') ?> <?= htmlspecialchars($pl['parcelle_nom'] . ' — ' . $pl['exploitation_nom']) ?></li>
                    <li><?= icone('sol') ?> <?= number_format($pl['superficie'], 2, ',', ' ') ?> ha</li>
                    <li><?= icone('calendrier') ?> <?= $pl['date_plantation'] > date('Y-m-d') ? 'Plantation prévue le' : 'Plantée le' ?> <?= date('d/m/Y', strtotime($pl['date_plantation'])) ?>
                        · récolte le <?= date('d/m/Y', strtotime($pl['date_recolte'])) ?></li>
                </ul>
                <?php if (PlantationC::plantationProche($pl['date_plantation'])): ?>
                    <p class="alerte"><?= icone('cloche') ?> <span><strong>Plantation proche</strong>
                        <small>Prévue <?= PlantationC::compteARebours($pl['date_plantation']) ?> : préparez la parcelle.</small></span></p>
                <?php elseif ($statut === 'Planifiée'): ?>
                    <small class="muted">Prévue <?= PlantationC::compteARebours($pl['date_plantation']) ?></small>
                <?php else: ?>
                <div class="progression"><span style="width: <?= $avancement ?>%"></span></div>
                <small class="muted"><?= $avancement ?> % du cycle</small>
                <?php endif; ?>
            </div>
            <div class="carte-element-pied">
                <a class="action" href="formPlantation.php?id=<?= $pl['id_plantation'] ?>"><?= icone('modifier') ?> Modifier</a>
                <form method="POST" action="supprimerPlantation.php" class="en-ligne" onsubmit="return confirm('Supprimer cette plantation ?')">
                    <?= champCsrf() ?>
                    <input type="hidden" name="id" value="<?= $pl['id_plantation'] ?>">
                    <button type="submit" class="action supprimer"><?= icone('supprimer') ?> Supprimer</button>
                </form>
            </div>
        </article>
    <?php endforeach; ?>
</div>
<?php endif; ?>
<?php require '../layout/bas.php'; ?>
