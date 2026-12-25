<?php
// Haut de page du Front Office (espace agriculteur).
// Variables attendues : $titre (titre de la page), $pageActive (lien du menu à mettre en valeur).
require_once __DIR__ . '/icones.php';
require_once __DIR__ . '/images.php';
require_once __DIR__ . '/../../Controller/NotificationC.php';
require_once __DIR__ . '/../../Controller/MessagerieC.php';
$nbNotifications = (new NotificationC())->nombreNonLues($_SESSION['id']);     // bonus Module 6 : cloche
$nbMessages = (new MessagerieC())->nombreNonLus($_SESSION['id'], estAdmin());     // messagerie : badge des messages non lus
$lienActif = function ($page) use ($pageActive) {
    return $page === $pageActive ? 'actif' : '';
};
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($titre) ?> - AgriTwin</title>
    <link rel="stylesheet" href="../assets/style.css?v=<?= filemtime(__DIR__ . '/../assets/style.css') ?>">
    <script>if (localStorage.getItem('theme') === 'sombre') document.documentElement.classList.add('sombre');</script>
</head>
<body class="front">
<header class="barre-front">
    <a class="marque" href="<?= estAdmin() ? 'profil.php' : 'mesExploitations.php' ?>"><img src="../assets/logo-icone.png" alt=""><span>AGRI<b>TWIN</b></span></a>
    <nav class="menu-front">
        <?php if (!estAdmin()): ?>
            <a class="<?= $lienActif('exploitations') ?>" href="mesExploitations.php" aria-label="Exploitations"><?= icone('exploitation') ?> <span>Exploitations</span></a>
            <a class="<?= $lienActif('parcelles') ?>" href="mesParcelles.php" aria-label="Parcelles"><?= icone('parcelle') ?> <span>Parcelles</span></a>
            <a class="<?= $lienActif('semences') ?>" href="recommandations.php" aria-label="Semences"><?= icone('semence') ?> <span>Semences</span></a>
            <a class="<?= $lienActif('plantations') ?>" href="mesPlantations.php" aria-label="Plantations"><?= icone('culture') ?> <span>Plantations</span></a>
            <a class="<?= $lienActif('simulations') ?>" href="mesSimulations.php" aria-label="Simulations"><?= icone('simulation') ?> <span>Simulations</span></a>
            <a class="<?= $lienActif('conseils') ?>" href="conseils.php" aria-label="Conseils"><?= icone('conseil') ?> <span>Conseils</span></a>
            <a class="<?= $lienActif('journal') ?>" href="journal.php" aria-label="Journal"><?= icone('journal') ?> <span>Journal</span></a>
        <?php endif; ?>
        <?php if (estAdmin()): ?>
            <a href="../BackOffice/listeUtilisateurs.php"><?= icone('utilisateurs') ?> <span>Administration</span></a>
        <?php endif; ?>
    </nav>
    <div class="profil-mini">
        <!-- Clic sur l'avatar ou le nom = Mon profil -->
        <a class="lien-profil <?= $lienActif('profil') ?>" href="profil.php" title="Mon profil">
            <span class="pastille"><?= htmlspecialchars(mb_strtoupper(mb_substr($_SESSION['prenom'], 0, 1))) ?></span>
            <span><?= htmlspecialchars($_SESSION['prenom']) ?></span>
        </a>
        <a class="bouton-sortir bouton-cloche bouton-messagerie <?= $lienActif('messagerie') ?>" href="<?= estAdmin() ? '../BackOffice/' : '' ?>messagerie.php" title="Messagerie" aria-label="Messagerie<?= $nbMessages > 0 ? " ($nbMessages non lus)" : '' ?>"><?= icone('message') ?>
            <?php if ($nbMessages > 0): ?><b class="pastille-notif"><?= $nbMessages ?></b><?php endif; ?></a>
        <a class="bouton-sortir bouton-loupe <?= $lienActif('recherche') ?>" href="<?= estAdmin() ? '../BackOffice/' : '' ?>recherche.php" title="Rechercher" aria-label="Rechercher"><?= icone('chercher') ?></a>
        <a class="bouton-sortir bouton-cloche <?= $lienActif('notifications') ?>" href="<?= estAdmin() ? '../BackOffice/' : '' ?>notifications.php" title="Notifications"><?= icone('cloche') ?>
            <?php if ($nbNotifications > 0): ?><b class="pastille-notif"><?= $nbNotifications ?></b><?php endif; ?></a>
        <button type="button" class="bouton-sortir bouton-theme" onclick="changerTheme()" title="Mode sombre / clair"><?= icone('lune') ?></button>
        <a class="bouton-sortir" href="deconnexion.php" title="Déconnexion"><?= icone('sortir') ?></a>
    </div>
</header>
<main class="page">
<?php afficherMessage(); ?>
