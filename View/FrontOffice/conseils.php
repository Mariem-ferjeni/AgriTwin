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
// Conseils personnalisés : cultures, saison actuelle, climat de la région et observations du journal
$saison = ConseilAgricoleC::saison();
$situation = $cc->situation($_SESSION['id']);
$pourMoi = $cc->conseilsPourMoi($situation, $saison);

// Boutons de saison : nombre de conseils par saison, avec les autres filtres choisis
$parSaison = array_count_values(array_column($cc->listeConseils(['saison' => ''] + $filtres), 'saison'));
$autresFiltres = array_filter(['recherche' => $filtres['recherche'], 'categorie' => $filtres['categorie'], 'type_culture' => $filtres['type_culture']]);
$majuscule = fn($s) => mb_strtoupper(mb_substr($s, 0, 1)) . mb_substr($s, 1);      // ucfirst() ne gère pas « é »
$lienSaison = fn($s) => 'conseils.php?' . htmlspecialchars(http_build_query($autresFiltres + ($s !== '' ? ['saison' => $s] : []))) . '#bibliotheque';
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
        <div><strong><?= count($pourMoi['moment']) ?></strong><span>Pour moi en ce moment</span></div></div>
    <div class="stat"><div class="stat-icone"><?= icone('modifier') ?></div>
        <div><strong><a href="mesConseils.php"><?= count($mesConseils) ?> rédigé(s)</a></strong><span>Mes conseils</span></div></div>
</div>

<?php if (!$filtreActif): ?>
    <!-- Situation de l'agriculteur : elle explique le choix des conseils -->
    <section class="carte espace-bas">
        <h2><?= icone('lieu') ?> Votre situation</h2>
        <ul class="infos situation">
            <li><?= icone('calendrier') ?> <span>Saison : <strong><?= $majuscule($saison) ?></strong></span></li>
            <li><?= icone('culture') ?> <span>Cultures :
                <strong><?= htmlspecialchars(implode(', ', array_unique(array_column($situation['cultures'], 'culture')))) ?: 'aucune plantation' ?></strong></span></li>
            <?php foreach (array_column($situation['cultures'], 'region', 'lieu') as $lieu => $region): ?>
                <?php if (isset(ConseilAgricoleC::CLIMATS[$region])): ?>
                    <li><?= icone('pluie') ?> <span><?= htmlspecialchars($lieu) ?> : <strong>climat <?= ConseilAgricoleC::CLIMATS[$region][0] ?></strong></span></li>
                <?php endif; ?>
            <?php endforeach; ?>
            <li><?= icone('observation') ?> <a href="journal.php"><?= count($situation['observations']) ?> observation(s) à suivre</a></li>
        </ul>
        <?php if (empty($situation['cultures'])): ?>
            <p class="muted">Ajoutez une plantation pour recevoir des conseils adaptés à vos cultures et à votre région.
                <a href="formPlantation.php">Ajouter une plantation</a></p>
        <?php endif; ?>
    </section>

    <div class="entete-section">
        <div>
            <h2>Conseils pour vous en ce moment</h2>
            <p>Choisis d'après vos cultures, la saison (<?= $saison ?>), le climat de votre région et vos observations.</p>
        </div>
    </div>
    <?php if (empty($pourMoi['moment'])): ?>
        <p class="carte vide">Aucun conseil pour vos cultures en cette saison. Parcourez tous les conseils ci-dessous.</p>
    <?php else: ?>
    <div class="grille-cartes espace-bas">
        <?php foreach ($pourMoi['moment'] as $c): require '../partials/carte_conseil.php'; endforeach; ?>
    </div>
    <?php endif; ?>

    <?php if (!empty($pourMoi['avenir'])): ?>
    <div class="entete-section">
        <div>
            <h2>À préparer pour la saison prochaine</h2>
            <p>Prochaine saison : <?= ConseilAgricoleC::saisonSuivante($saison) ?>.</p>
        </div>
    </div>
    <div class="grille-cartes espace-bas">
        <?php foreach ($pourMoi['avenir'] as $c): require '../partials/carte_conseil.php'; endforeach; ?>
    </div>
    <?php endif; ?>
<?php endif; ?>

<div class="entete-section" id="bibliotheque">
    <div>
        <h2>Tous les conseils</h2>
        <p>Recherchez par mot-clé, catégorie, saison ou type de culture.</p>
    </div>
    <a class="bouton" href="formConseil.php"><?= icone('ajouter') ?> Proposer un conseil</a>
</div>

<!-- Boutons de saison : un clic filtre la bibliothèque -->
<nav class="saisons" aria-label="Filtrer par saison">
    <a class="action<?= $filtres['saison'] === '' ? ' saison-choisie' : '' ?>" href="<?= $lienSaison('') ?>">Toutes (<?= array_sum($parSaison) ?>)</a>
    <?php foreach (ConseilAgricoleC::SAISONS as $s): ?>
        <a class="action<?= $filtres['saison'] === $s ? ' saison-choisie' : '' ?>" href="<?= $lienSaison($s) ?>"><?= htmlspecialchars($majuscule($s)) ?>
            (<?= $parSaison[$s] ?? 0 ?>)<?= $s === $saison ? ' · en ce moment' : '' ?></a>
    <?php endforeach; ?>
</nav>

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
