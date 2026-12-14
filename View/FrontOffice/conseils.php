<?php
// READ (Front Office) : bibliothèque des conseils publiés + filtres + conseils adaptés aux cultures de l'agriculteur
require_once '../../session.php';
require_once '../../Controller/ConseilAgricoleC.php';
require_once '../../Controller/CategorieConseilC.php';
exigerAgriculteur();

$cc = new ConseilAgricoleC();
$filtres = [
    'recherche'    => trim($_GET['recherche'] ?? ''),
    'categorie'    => (int) ($_GET['categorie'] ?? 0),
    'saison'       => $_GET['saison'] ?? '',
    'type_culture' => $_GET['type_culture'] ?? '',
    'statut'       => 'publié'          // règle CO6 : seuls les conseils publiés sont visibles par tous
];
$liste = $cc->listeConseils($filtres);
$pourMoi = $cc->conseilsPourMesCultures($_SESSION['id']);
$categories = (new CategorieConseilC())->listeCategories();
$mesConseils = $cc->listeConseils(['auteur' => $_SESSION['id']]);
$filtreActif = $filtres['recherche'] !== '' || $filtres['categorie'] > 0 || $filtres['saison'] !== '' || $filtres['type_culture'] !== '';

$titre = 'Conseils agricoles';
$pageActive = 'conseils';
require '../layout/front_haut.php';
?>
<section class="bandeau">
    <img class="bandeau-photo" src="../assets/images/arrosage.jpg" alt="">
    <?= videoFond('../assets/videos/arrosage.mp4', 'bandeau-photo') ?>
    <h1>Conseils agricoles</h1>
    <p>Des recommandations pratiques pour l'irrigation, la protection des cultures, la fertilisation et la récolte.
       Partagez aussi votre propre expérience.</p>
</section>

<div class="stats">
    <div class="stat"><div class="stat-icone"><?= icone('conseil') ?></div>
        <div><strong><?= count($liste) ?></strong><span>Conseils <?= $filtreActif ? 'trouvés' : 'publiés' ?></span></div></div>
    <div class="stat"><div class="stat-icone"><?= icone('culture') ?></div>
        <div><strong><?= count($pourMoi) ?></strong><span>Pour mes cultures</span></div></div>
    <div class="stat"><div class="stat-icone"><?= icone('modifier') ?></div>
        <div><strong><a href="mesConseils.php"><?= count($mesConseils) ?> rédigé(s)</a></strong><span>Mes conseils</span></div></div>
</div>

<?php if (!empty($pourMoi) && !$filtreActif): ?>
    <div class="entete-section">
        <div>
            <h2>Pour vos cultures</h2>
            <p>Choisis d'après les catégories des cultures plantées sur vos parcelles.</p>
        </div>
    </div>
    <div class="grille-cartes espace-bas">
        <?php foreach ($pourMoi as $c): require '../partials/carte_conseil.php'; endforeach; ?>
    </div>
<?php endif; ?>

<div class="entete-section">
    <div>
        <h2>Tous les conseils</h2>
        <p>Recherchez par mot-clé, catégorie, saison ou type de culture.</p>
    </div>
    <a class="bouton" href="formConseil.php"><?= icone('ajouter') ?> Proposer un conseil</a>
</div>

<form class="filtres" method="GET">
    <input type="text" name="recherche" value="<?= htmlspecialchars($filtres['recherche']) ?>" placeholder="Rechercher : irrigation, olivier…">
    <select name="categorie">
        <option value="0">Toutes les catégories</option>
        <?php foreach ($categories as $k): ?>
            <option value="<?= $k['id_categorie_conseil'] ?>" <?= $k['id_categorie_conseil'] == $filtres['categorie'] ? 'selected' : '' ?>><?= htmlspecialchars($k['nom']) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="saison">
        <option value="">Toutes les saisons</option>
        <?php foreach (ConseilAgricoleC::SAISONS as $s): ?>
            <option value="<?= htmlspecialchars($s) ?>" <?= $s === $filtres['saison'] ? 'selected' : '' ?>><?= ucfirst(htmlspecialchars($s)) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="type_culture">
        <option value="">Toutes les cultures</option>
        <?php foreach (ConseilAgricoleC::TYPES_CULTURE as $t): ?>
            <option value="<?= htmlspecialchars($t) ?>" <?= $t === $filtres['type_culture'] ? 'selected' : '' ?>><?= htmlspecialchars($t) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit">Filtrer</button>
    <?php if ($filtreActif): ?><a class="action" href="conseils.php">Effacer</a><?php endif; ?>
</form>

<?php if (empty($liste)): ?>
    <p class="carte vide">Aucun conseil ne correspond à votre recherche.</p>
<?php else: ?>
    <div class="grille-cartes">
        <?php foreach ($liste as $c): require '../partials/carte_conseil.php'; endforeach; ?>
    </div>
<?php endif; ?>
<?php require '../layout/bas.php'; ?>
