<?php
// Haut de page du Back Office (administration) : barre latérale + en-tête.
// Variables attendues : $titre (titre de la page), $pageActive (lien de la barre latérale à mettre en valeur).
require_once __DIR__ . '/icones.php';
require_once __DIR__ . '/images.php';
require_once __DIR__ . '/../../Controller/NotificationC.php';
require_once __DIR__ . '/../../Controller/MessagerieC.php';
$nbNotifications = (new NotificationC())->nombreNonLues($_SESSION['id']);     // bonus Module 6 : cloche
$nbMessages = (new MessagerieC())->nombreNonLus($_SESSION['id'], estAdmin());     // messagerie : badge des messages non lus
$backOffice = true;     // indique à bas.php de fermer la zone principale du Back Office
$lienActif = function ($page) use ($pageActive) {
    return $page === $pageActive ? 'actif' : '';
};
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($titre) ?> - Administration AgriTwin</title>
    <link rel="stylesheet" href="../assets/style.css?v=<?= filemtime(__DIR__ . '/../assets/style.css') ?>">
    <script>if (localStorage.getItem('theme') === 'sombre') document.documentElement.classList.add('sombre');</script>
</head>
<body class="back">
<!-- Fond décoratif : plusieurs vidéos s'enchaînent, en commençant au hasard (aucun effet sur le fonctionnement) -->
<video class="video-page" id="video-fond" autoplay muted playsinline aria-hidden="true"></video>
<script>
(function () {
    const video = document.getElementById('video-fond');
    const liste = ['cultures/olivier', 'arrosage', 'cultures/tomate', 'tracteur', 'cultures/oranger',
                   'mains', 'cultures/pomme-de-terre', 'cultures/ble-dur', 'cultures/piment', 'champ'];
    let i = Math.floor(Math.random() * liste.length);
    const suivante = () => { video.src = '../assets/videos/' + liste[i] + '.mp4'; i = (i + 1) % liste.length; video.play().catch(() => {}); };
    video.addEventListener('ended', suivante);
    suivante();
})();
</script>
<!-- Téléphone et tablette : le menu est caché, le bouton « Menu » de l'en-tête l'ouvre (basculerMenu dans validation.js) -->
<div class="voile-menu" onclick="basculerMenu(false)"></div>
<aside class="sidebar" id="menu-admin">
    <button type="button" class="bouton-sortir bouton-fermer" onclick="basculerMenu(false)" title="Fermer le menu" aria-label="Fermer le menu"><?= icone('fermer') ?></button>
    <a class="marque marque-claire" href="listeUtilisateurs.php">
        <img src="../assets/logo-icone.png" alt=""><span>AGRI<b>TWIN</b></span>
    </a>
    <p class="sidebar-titre">Gestion</p>
    <nav>
        <a class="<?= $lienActif('utilisateurs') ?>" href="listeUtilisateurs.php"><?= icone('utilisateurs') ?> Utilisateurs</a>
        <a class="<?= $lienActif('exploitations') ?>" href="listeExploitations.php"><?= icone('exploitation') ?> Exploitations</a>
        <a class="<?= $lienActif('parcelles') ?>" href="listeParcelles.php"><?= icone('parcelle') ?> Parcelles</a>
        <a class="<?= $lienActif('interventions') ?>" href="listeInterventions.php"><?= icone('intervention') ?> Interventions</a>
    </nav>
    <p class="sidebar-titre">Semences</p>
    <nav>
        <a class="<?= $lienActif('semences') ?>" href="listeSemences.php"><?= icone('semence') ?> Semences</a>
        <a class="<?= $lienActif('recommandations') ?>" href="listeRecommandations.php"><?= icone('etoile') ?> Recommandations</a>
    </nav>
    <p class="sidebar-titre">Cultures</p>
    <nav>
        <a class="<?= $lienActif('categories') ?>" href="listeCategoriesCulture.php"><?= icone('categorie') ?> Catégories</a>
        <a class="<?= $lienActif('cultures') ?>" href="listeCultures.php"><?= icone('culture') ?> Catalogue</a>
        <a class="<?= $lienActif('plantations') ?>" href="listePlantations.php"><?= icone('calendrier') ?> Plantations</a>
    </nav>
    <p class="sidebar-titre">Simulation</p>
    <nav>
        <a class="<?= $lienActif('simulations') ?>" href="listeSimulations.php"><?= icone('simulation') ?> Simulations</a>
        <a class="<?= $lienActif('resultats') ?>" href="listeResultats.php"><?= icone('graphique') ?> Résultats</a>
    </nav>
    <p class="sidebar-titre">Conseils</p>
    <nav>
        <a class="<?= $lienActif('categoriesConseil') ?>" href="listeCategoriesConseil.php"><?= icone('categorie') ?> Catégories</a>
        <a class="<?= $lienActif('conseils') ?>" href="listeConseils.php"><?= icone('conseil') ?> Conseils</a>
    </nav>
    <p class="sidebar-titre">Journal de bord</p>
    <nav>
        <a class="<?= $lienActif('observations') ?>" href="listeObservations.php"><?= icone('observation') ?> Observations</a>
        <a class="<?= $lienActif('actions') ?>" href="listeActions.php"><?= icone('action') ?> Actions</a>
    </nav>
    <p class="sidebar-titre">Mon compte</p>
    <nav>
        <a href="../FrontOffice/profil.php"><?= icone('utilisateur') ?> Mon profil</a>
        <a href="../FrontOffice/deconnexion.php"><?= icone('sortir') ?> Déconnexion</a>
    </nav>
</aside>
<div class="zone-back">
    <header class="entete-back">
        <button type="button" class="bouton-sortir bouton-menu" onclick="basculerMenu(true)" aria-controls="menu-admin" aria-expanded="false"><?= icone('menu') ?> Menu</button>
        <h1><?= htmlspecialchars($titre) ?></h1>
        <div class="profil-mini">
            <span class="pastille"><?= htmlspecialchars(mb_strtoupper(mb_substr($_SESSION['prenom'], 0, 1))) ?></span>
            <span><?= htmlspecialchars($_SESSION['prenom']) ?> · <small>Administrateur</small></span>
            <a class="bouton-sortir bouton-cloche bouton-messagerie <?= $lienActif('messagerie') ?>" href="messagerie.php" title="Messagerie" aria-label="Messagerie<?= $nbMessages > 0 ? " ($nbMessages non lus)" : '' ?>"><?= icone('message') ?>
                <?php if ($nbMessages > 0): ?><b class="pastille-notif"><?= $nbMessages ?></b><?php endif; ?></a>
            <a class="bouton-sortir bouton-loupe <?= $lienActif('recherche') ?>" href="recherche.php" title="Rechercher" aria-label="Rechercher"><?= icone('chercher') ?></a>
            <a class="bouton-sortir bouton-cloche <?= $lienActif('notifications') ?>" href="notifications.php" title="Notifications"><?= icone('cloche') ?>
                <?php if ($nbNotifications > 0): ?><b class="pastille-notif"><?= $nbNotifications ?></b><?php endif; ?></a>
            <button type="button" class="bouton-sortir bouton-theme" onclick="changerTheme()" title="Mode sombre / clair"><?= icone('lune') ?></button>
        </div>
    </header>
    <main class="page">
    <?php afficherMessage(); ?>
