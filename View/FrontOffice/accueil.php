<?php
// Page d'accueil publique (landing page) : le visiteur découvre AgriTwin avant de se connecter.
// Aucune donnée de la base n'est lue : la page est accessible sans authentification.
// Les boutons mènent toujours à la connexion ou à l'inscription : on choisit son compte
// (agriculteur ou administrateur) avant d'entrer dans un espace.
require_once '../../session.php';             // nécessaire au jeton de sécurité de Grigori (assistant)
require_once '../layout/icones.php';

// Fonctionnalités présentées : [icône, titre, texte]
$fonctionnalites = [
    ['exploitation', 'Exploitations et parcelles', 'Décrivez vos terres, découpez-les en parcelles et suivez les interventions faites sur chacune.'],
    ['semence', 'Semences recommandées', 'Un score d\'adaptation compare chaque semence au sol et au climat de votre parcelle.'],
    ['culture', 'Plantations et récoltes', 'Planifiez vos cultures, suivez leur cycle et voyez venir les dates de récolte.'],
    ['simulation', 'Simulations et jumeau 3D', 'Testez une culture avant de la planter : rendement, eau, coûts, marge et parcelle en 3D.'],
    ['conseil', 'Conseils personnalisés', 'Des conseils choisis selon vos cultures, la saison et le climat de votre région.'],
    ['journal', 'Journal de bord', 'Notez vos observations, décidez des actions et recevez une alerte en cas de retard.'],
];

$titre = 'AgriTwin - L\'agriculture intelligente';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="AgriTwin, la plateforme agricole intelligente : exploitations, simulations, conseils et journal de bord.">
    <title><?= htmlspecialchars($titre) ?></title>
    <link rel="icon" href="../assets/logo-icone.png">
    <link rel="stylesheet" href="../assets/style.css?v=<?= filemtime(__DIR__ . '/../assets/style.css') ?>">
</head>
<body class="accueil">
<!-- Ouverture du site : même animation du logo que la page de connexion (rideau, pousse, logo, nom) -->
<div class="ouverture" aria-hidden="true"><span class="ouverture-logo"></span><span class="ouverture-nom">AGRITWIN</span><span class="ouverture-trait"></span></div>

<!-- En-tête : logo, liens vers les sections et boutons de compte -->
<header class="accueil-entete">
    <a class="marque" href="accueil.php"><img src="../assets/logo-icone.png" alt=""><span>AGRI<b>TWIN</b></span></a>
    <nav class="accueil-liens" aria-label="Sections de la page">
        <a href="#a-propos">À propos</a>
        <a href="#fonctionnalites">Fonctionnalités</a>
    </nav>
    <div class="accueil-boutons">
        <a class="bouton bouton-ligne" href="connexion.php">Se connecter</a>
        <a class="bouton accueil-masquer-mobile" href="inscription.php">Créer un compte</a>
    </div>
</header>

<main>
    <!-- Section principale : photo agricole, nom, slogan et boutons -->
    <section class="accueil-hero">
        <img class="accueil-hero-fond" src="../assets/images/champ.jpg" alt="">
        <video class="accueil-hero-fond" src="../assets/videos/accueil.mp4" poster="../assets/images/champ.jpg" autoplay muted loop playsinline aria-hidden="true"></video>
        <div class="accueil-hero-texte">
            <p class="accueil-etiquette"><?= icone('culture') ?> Plateforme agricole intelligente</p>
            <h1>AgriTwin</h1>
            <p class="accueil-slogan">L'agriculture intelligente, pour un avenir durable.</p>
            <p class="accueil-intro">Gérez vos exploitations, simulez vos récoltes avant de planter
                et recevez des conseils adaptés à votre région.</p>
            <div class="accueil-actions">
                <a class="bouton" href="inscription.php"><?= icone('ajouter') ?> Créer un compte</a>
                <a class="bouton bouton-ligne bouton-ligne-clair" href="connexion.php">Se connecter</a>
            </div>
        </div>
        <a class="accueil-defiler" href="#a-propos" aria-label="Découvrir AgriTwin"><?= icone('retour') ?></a>
    </section>

    <!-- À propos -->
    <section class="accueil-section accueil-apropos" id="a-propos">
        <div class="accueil-apropos-image apparition">
            <img src="../assets/images/mains.jpg" alt="Mains d'agriculteur tenant une jeune pousse" loading="lazy">
        </div>
        <div class="apparition">
            <p class="accueil-surtitre">À propos d'AgriTwin</p>
            <h2>Le jumeau numérique de votre exploitation</h2>
            <p>AgriTwin réunit au même endroit tout ce qui concerne vos terres : parcelles, cultures, interventions
               et observations. À partir de ces informations, la plateforme simule vos récoltes, vous alerte au bon moment
               et vous propose des conseils adaptés.</p>
            <p>L'objectif : <strong>prendre de meilleures décisions</strong>, économiser l'eau et les intrants,
               et préparer une agriculture plus durable.</p>
            <ul class="accueil-points">
                <li><?= icone('action') ?> Un espace personnel et sécurisé pour chaque agriculteur</li>
                <li><?= icone('action') ?> Des simulations avant de planter, pour limiter les risques</li>
                <li><?= icone('action') ?> Des données claires sur ordinateur comme sur téléphone</li>
            </ul>
        </div>
    </section>

    <!-- Fonctionnalités principales -->
    <section class="accueil-section" id="fonctionnalites">
        <div class="accueil-titre-section apparition">
            <p class="accueil-surtitre">Fonctionnalités</p>
            <h2>Tout pour piloter votre exploitation</h2>
        </div>
        <div class="accueil-grille">
            <?php foreach ($fonctionnalites as [$icone, $nom, $texte]): ?>
                <article class="accueil-carte apparition">
                    <span class="accueil-carte-icone"><?= icone($icone) ?></span>
                    <h3><?= $nom ?></h3>
                    <p><?= $texte ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Dernier appel -->
    <section class="accueil-appel apparition">
        <h2>Prêt à cultiver plus intelligemment ?</h2>
        <p>La création d'un compte agriculteur est gratuite et ne prend qu'une minute.</p>
        <a class="bouton" href="inscription.php"><?= icone('ajouter') ?> Créer un compte</a>
    </section>
</main>

<!-- Pied de page -->
<footer class="accueil-pied">
    <div class="accueil-pied-colonnes">
        <div>
            <a class="marque" href="accueil.php"><img src="../assets/logo-icone.png" alt=""><span>AGRI<b>TWIN</b></span></a>
            <p>L'agriculture intelligente, pour un avenir durable.</p>
        </div>
        <nav aria-label="Découvrir">
            <h3>Découvrir</h3>
            <a href="#a-propos">À propos</a>
            <a href="#fonctionnalites">Fonctionnalités</a>
        </nav>
        <nav aria-label="Compte">
            <h3>Compte</h3>
            <a href="connexion.php">Se connecter</a>
            <a href="inscription.php">Créer un compte</a>
            <a href="motDePasseOublie.php">Mot de passe oublié</a>
        </nav>
    </div>
    <p class="accueil-copyright">© <?= date('Y') ?> AgriTwin · Projet universitaire · PHP, MySQL et architecture MVC</p>
</footer>

<?php $grigoriPublic = true;            // page publique : Grigori parle comme à un visiteur, même si une session est ouverte
require '../layout/grigori.php';          // Grigori, l'assistant d'AgriTwin ?>

<!-- Animations légères : chaque bloc .apparition apparaît en douceur quand il arrive à l'écran.
     Sans JavaScript, la classe « js » n'est pas ajoutée : tout reste visible. -->
<script>
    document.documentElement.classList.add('js');
    const observateur = new IntersectionObserver(function (entrees) {
        entrees.forEach(function (e) {
            if (e.isIntersecting) { e.target.classList.add('visible'); observateur.unobserve(e.target); }
        });
    }, { threshold: 0.15 });
    document.querySelectorAll('.apparition').forEach(function (bloc) { observateur.observe(bloc); });
    // En-tête : fond plein dès qu'on quitte le haut de la page
    const entete = document.querySelector('.accueil-entete');
    addEventListener('scroll', function () { entete.classList.toggle('defile', scrollY > 40); }, { passive: true });
</script>
</body>
</html>
