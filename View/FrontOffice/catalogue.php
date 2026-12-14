<?php
// READ (Front Office) : catalogue des cultures (consultation seulement, géré par l'admin)
require_once '../../session.php';
require_once '../../Controller/CultureC.php';
require_once '../../Controller/CategorieCultureC.php';
exigerAgriculteur();

$cc = new CultureC();
$kc = new CategorieCultureC();
$recherche = trim($_GET['recherche'] ?? '');
$filtreCategorie = (int) ($_GET['categorie'] ?? 0);
$filtreSaison = $_GET['saison'] ?? '';
$liste = $cc->listeCultures($recherche, $filtreCategorie, $filtreSaison);
$categories = $kc->listeCategories();

$titre = 'Catalogue des cultures';
$pageActive = 'plantations';
require '../layout/front_haut.php';
?>
<section class="bandeau">
    <img class="bandeau-photo" src="../assets/images/arrosage.jpg" alt="">
    <?= videoFond('../assets/videos/arrosage.mp4', 'bandeau-photo') ?>
    <h1>Catalogue des cultures</h1>
    <p>Choisissez une culture adaptée à la saison, puis plantez-la sur une de vos parcelles.</p>
</section>

<form class="filtres" method="GET">
    <div class="champ-recherche">
        <?= icone('chercher') ?>
        <input type="text" name="recherche" value="<?= htmlspecialchars($recherche) ?>" placeholder="Rechercher une culture ou une variété…">
    </div>
    <select name="categorie">
        <option value="0">Toutes les catégories</option>
        <?php foreach ($categories as $k): ?>
            <option value="<?= $k['id_categorie'] ?>" <?= $k['id_categorie'] == $filtreCategorie ? 'selected' : '' ?>><?= htmlspecialchars($k['nom_categorie']) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="saison">
        <option value="">Toutes les saisons</option>
        <?php foreach (CultureC::SAISONS as $s): ?>
            <option value="<?= htmlspecialchars($s) ?>" <?= $s === $filtreSaison ? 'selected' : '' ?>><?= ucfirst(htmlspecialchars($s)) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit">Filtrer</button>
    <?php if ($recherche !== '' || $filtreCategorie > 0 || $filtreSaison !== ''): ?>
        <a class="action" href="catalogue.php">Effacer</a>
    <?php endif; ?>
</form>

<?php if (empty($liste)): ?>
    <p class="carte vide">Aucune culture trouvée.</p>
<?php else: ?>
<div class="grille-cartes">
    <?php foreach ($liste as $c): ?>
        <article class="carte-element">
            <div class="carte-element-haut" style="background-image: url('<?= imageCulture($c['nom']) ?>')">
                <?= videoFond(videoCulture($c['nom']), 'video-carte') ?>
                <span class="badge"><?= htmlspecialchars($c['nom_categorie']) ?></span>
            </div>
            <div class="carte-element-corps">
                <h3><?= htmlspecialchars($c['nom']) ?> <small class="muted"><?= htmlspecialchars($c['variete']) ?></small></h3>
                <ul class="infos">
                    <li><?= icone('calendrier') ?> Saison : <?= htmlspecialchars($c['saison']) ?></li>
                    <li><?= icone('culture') ?> <?= ucfirst(htmlspecialchars($c['type_culture'])) ?> · cycle de <?= $c['duree_cycle'] ?> jours</li>
                    <?php if ($c['description'] !== ''): ?>
                        <li><?= htmlspecialchars($c['description']) ?></li>
                    <?php endif; ?>
                </ul>
            </div>
            <div class="carte-element-pied">
                <a class="action" href="formPlantation.php?culture=<?= $c['id_culture'] ?>"><?= icone('ajouter') ?> Planter cette culture</a>
            </div>
        </article>
    <?php endforeach; ?>
</div>
<?php endif; ?>
<?php require '../layout/bas.php'; ?>
