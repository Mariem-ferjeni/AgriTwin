<?php
// Grigori, l'assistant d'AgriTwin : bouton flottant avec sa mascotte, bulle de pensée animée et fenêtre de discussion.
// Inclus par bas.php (toutes les pages du site) et par la page d'accueil publique.
// Le message de bienvenue et le sticker dépendent du rôle lu dans la session (aucun nouveau système de connexion).
// Sur la page d'accueil publique ($grigoriPublic = true), Grigori se comporte toujours comme pour un visiteur.
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/icones.php';

$grigoriPublic = !empty($grigoriPublic);
$grigoriRole = $grigoriPublic ? 'visiteur' : (estAdmin() ? 'admin' : (estConnecte() ? 'utilisateur' : 'visiteur'));
$grigoriAccueil = [
    'utilisateur' => [
        'texte'   => "Hey ! Moi, c’est Grigori, ton assistant AgriTwin. Une question qui te fait pousser des cheveux blancs ? Laisse-moi planter une idée !",
        'sticker' => 'salut-utilisateur.svg',
        'alt'     => 'Grigori sourit et fait coucou',
    ],
    'admin' => [
        'texte'   => "Salut Patron ! Grigori au rapport ! Le chef des champs est de retour. Quelle est la mission du jour ?",
        'sticker' => 'salut-admin.svg',
        'alt'     => 'Grigori avec une couronne fait le salut militaire',
    ],
    'visiteur' => [
        'texte'   => "Psst… Hé toi ! Moi, c’est Grigori. Bienvenue chez AgriTwin ! Viens découvrir le jardin, promis, je ne mords pas !",
        'sticker' => 'salut-visiteur.svg',
        'alt'     => 'Grigori, curieux, sort d’un buisson pour saluer',
    ],
][$grigoriRole];
$grigoriDossier = __DIR__ . '/../assets/grigori/';
$grigoriUrl = '../assets/grigori/';
?>
<link rel="stylesheet" href="<?= $grigoriUrl ?>grigori.css?v=<?= filemtime($grigoriDossier . 'grigori.css') ?>">
<div class="grigori" id="grigori" data-url="../FrontOffice/assistant.php" data-csrf="<?= jetonCsrf() ?>"
     data-cle="agritwin-grigori-<?= $grigoriPublic ? 0 : (int) ($_SESSION['id'] ?? 0) ?>" data-role="<?= $grigoriRole ?>" data-public="<?= $grigoriPublic ? 1 : 0 ?>"
     data-bienvenue="<?= htmlspecialchars($grigoriAccueil['texte']) ?>"
     data-sticker="<?= $grigoriUrl ?>stickers/<?= $grigoriAccueil['sticker'] ?>" data-sticker-alt="<?= htmlspecialchars($grigoriAccueil['alt']) ?>">

    <!-- Bulle de pensée : apparaît, reste environ 5 secondes, disparaît, puis revient (animation CSS) -->
    <div class="grigori-pensee" aria-hidden="true">
        <p>404 : Stress not found. Grigori is online.</p>
        <span class="grigori-rond grigori-rond-1"></span>
        <span class="grigori-rond grigori-rond-2"></span>
    </div>

    <button type="button" class="grigori-bouton" id="grigori-bouton" aria-controls="grigori-fenetre" aria-expanded="false"
            aria-label="Ouvrir la discussion avec Grigori">
        <img src="<?= $grigoriUrl ?>grigori.svg" alt="" width="52" height="52">
        <span class="grigori-nom">Grigori</span>
    </button>

    <section class="grigori-fenetre" id="grigori-fenetre" role="dialog" aria-labelledby="grigori-titre" hidden>
        <header class="grigori-entete">
            <img src="<?= $grigoriUrl ?>grigori.svg" alt="" width="46" height="46">
            <div>
                <h2 id="grigori-titre">Grigori</h2>
                <p>Ton assistant AgriTwin · Français · العربية</p>
            </div>
            <button type="button" class="grigori-fermer" id="grigori-fermer" aria-label="Fermer la discussion"><?= icone('fermer') ?></button>
        </header>
        <div class="grigori-messages" id="grigori-messages" aria-live="polite"></div>
        <div class="grigori-suggestions" id="grigori-suggestions"></div>
        <form class="grigori-saisie" id="grigori-form" autocomplete="off">
            <input type="text" id="grigori-question" maxlength="500" dir="auto" aria-label="Votre question"
                   placeholder="Écris ta question… / اكتب سؤالك">
            <button type="submit" class="grigori-envoyer" aria-label="Envoyer"><?= icone('envoyer') ?></button>
        </form>
        <p class="grigori-note">Réponses indicatives : demande l'avis d'un technicien pour les décisions importantes.</p>
    </section>
</div>
<script src="<?= $grigoriUrl ?>grigori.js?v=<?= filemtime($grigoriDossier . 'grigori.js') ?>"></script>
