<?php
require_once '../../session.php';
require_once '../../Controller/UtilisateurC.php';

$erreur = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    $email = trim($_POST['email'] ?? '');
    $motDePasse = $_POST['mot_de_passe'] ?? '';

    if ($email === '' || $motDePasse === '') {
        $erreur = 'Veuillez saisir votre email et votre mot de passe.';
    } else {
        $uc = new UtilisateurC();
        $user = $uc->connecter($email, $motDePasse);
        if ($user) {
            ouvrirSession($user);
            // Compte réinitialisé par l'administrateur : il faut d'abord choisir un nouveau mot de passe
            if ($user['doit_changer_mdp']) {
                header('Location: changerMotDePasse.php');
                exit;
            }
            // Chaque rôle a sa page d'accueil
            if ($user['role'] === 'admin') {
                header('Location: ../BackOffice/listeUtilisateurs.php');
            } else {
                header('Location: mesExploitations.php');
            }
            exit;
        }
        $erreur = 'Email ou mot de passe incorrect.';
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - AgriTwin</title>
    <link rel="stylesheet" href="../assets/style.css">
    <script>if (localStorage.getItem('theme') === 'sombre') document.documentElement.classList.add('sombre');</script>
</head>
<body class="page-auth">
<!-- Vidéo floutée sur toute la page (décorative, sans son) -->
<video class="video-page" src="../assets/videos/cultures/olivier.mp4" autoplay muted loop playsinline aria-hidden="true"></video>
<div class="auth">
<div class="auth-visuel">
    <img src="../assets/logo-icone.png" alt="Logo AgriTwin">
    <h1>Voir plus loin,<br><span>cultiver mieux</span></h1>
    <ul>
        <li>Exploitations, parcelles et cultures au même endroit</li>
        <li>Interventions, semences et simulations de rendement</li>
        <li>Espace personnel sécurisé</li>
    </ul>
</div>
<div class="carte">
    <h2>Connexion</h2>
    <?php afficherMessage(); ?>
    <?php if ($erreur !== ''): ?>
        <p class="erreur-globale"><?= $erreur ?></p>
    <?php endif; ?>

    <form method="POST" novalidate onsubmit="return validerConnexion(this)">
        <?= champCsrf() ?>
        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="<?= htmlspecialchars($email) ?>">
        <span class="erreur" id="erreur_email"></span>

        <label for="mot_de_passe">Mot de passe</label>
        <input type="password" id="mot_de_passe" name="mot_de_passe">
        <span class="erreur" id="erreur_mot_de_passe"></span>
        <p class="lien-oublie"><a href="motDePasseOublie.php">Mot de passe oublié ?</a></p>

        <button type="submit">Se connecter</button>
    </form>
    <p>Pas encore de compte ? <a href="inscription.php">Créer un compte</a></p>
</div>
</div>
<script src="../assets/validation.js"></script>
</body>
</html>
