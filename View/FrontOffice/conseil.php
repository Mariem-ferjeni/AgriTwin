<?php
// READ (Front Office) : détail d'un conseil publié (ou d'un de SES conseils, même non publié)
require_once '../../session.php';
require_once '../../Controller/ConseilAgricoleC.php';
exigerAgriculteur();

$cc = new ConseilAgricoleC();
$c = $cc->getConseil((int) ($_GET['id'] ?? 0));
// Règle CO6 : un conseil non publié n'est visible que par son auteur
if (!$c || ($c['statut'] !== 'publié' && $c['id_utilisateur'] != $_SESSION['id'])) {
    message('Conseil introuvable.', 'erreur');
    header('Location: conseils.php');
    exit;
}
// Pourquoi ce conseil concerne l'agriculteur, et est-ce le bon moment ?
$raisons = ConseilAgricoleC::raisons($c, $cc->situation($_SESSION['id']));
$saison = ConseilAgricoleC::saison();
if ($c['saison'] === $saison || $c['saison'] === "toute l'année") {
    $moment = "C'est le bon moment (" . $saison . ')';
} elseif ($c['saison'] === ConseilAgricoleC::saisonSuivante($saison)) {
    $moment = 'À préparer pour la saison prochaine (' . $c['saison'] . ')';
} else {
    $moment = 'Hors saison : conseil prévu pour la saison « ' . $c['saison'] . ' »';
}

// Autres conseils publiés de la même catégorie
$memeCategorie = array_slice(array_filter(
    $cc->listeConseils(['categorie' => $c['id_categorie_conseil'], 'statut' => 'publié']),
    fn($x) => $x['id_conseil'] != $c['id_conseil']), 0, 3);

$titre = $c['titre'];
$pageActive = 'conseils';
require '../layout/front_haut.php';
?>
<a class="action" href="conseils.php"><?= icone('retour') ?> Tous les conseils</a>

<section class="bandeau">
    <img class="bandeau-photo" src="<?= imageTypeCulture($c['type_culture']) ?>" alt="">
    <?= videoFond(videoCulture(basename(imageTypeCulture($c['type_culture']), '.jpg')), 'bandeau-photo') ?>
    <h1><?= htmlspecialchars($c['titre']) ?></h1>
    <p><span class="badge"><?= htmlspecialchars($c['categorie_nom']) ?></span>
        <?php if ($c['statut'] !== 'publié'): ?><span class="badge <?= ConseilAgricoleC::classeStatut($c['statut']) ?>"><?= $c['statut'] ?></span><?php endif; ?>
        <br><small class="muted">
        <?= $c['auteur_role'] === 'admin' ? 'Équipe AgriTwin' : 'Par ' . htmlspecialchars($c['auteur_prenom'] . ' ' . $c['auteur_nom']) ?>
        <?= $c['date_publication'] ? ' · publié le ' . date('d/m/Y', strtotime($c['date_publication'])) : '' ?></small></p>
</section>

<div class="grille-2">
    <div class="carte texte-conseil">
        <h2><?= icone('conseil') ?> Le conseil</h2>
        <p><?= nl2br(htmlspecialchars($c['contenu'])) ?></p>
    </div>
    <div class="carte">
        <h2><?= icone('categorie') ?> En bref</h2>
        <ul class="infos">
            <li><?= icone('culture') ?> Cultures : <?= htmlspecialchars($c['type_culture']) ?></li>
            <li><?= icone('calendrier') ?> Saison : <?= htmlspecialchars($c['saison']) ?></li>
            <li><?= icone('categorie') ?> Catégorie : <?= htmlspecialchars($c['categorie_nom']) ?></li>
        </ul>
        <h3>Pourquoi ce conseil ?</h3>
        <ul class="raisons">
            <li><?= icone('calendrier') ?> <?= htmlspecialchars($moment) ?></li>
            <?php foreach ($raisons as [$icone, $texte]): ?>
                <li><?= icone($icone) ?> <?= htmlspecialchars($texte) ?></li>
            <?php endforeach; ?>
        </ul>
        <?php if (empty($raisons)): ?><p class="muted">Ce conseil ne correspond pas aux cultures plantées sur vos parcelles.</p><?php endif; ?>
        <?php if ($c['id_utilisateur'] == $_SESSION['id']): ?>
            <div class="actions-page">
                <a class="bouton" href="formConseil.php?id=<?= $c['id_conseil'] ?>"><?= icone('modifier') ?> Modifier</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php if (!empty($memeCategorie)): ?>
    <div class="entete-section"><div><h2>Dans la même catégorie</h2></div></div>
    <div class="grille-cartes">
        <?php foreach ($memeCategorie as $c): require '../partials/carte_conseil.php'; endforeach; ?>
    </div>
<?php endif; ?>
<?php require '../layout/bas.php'; ?>
