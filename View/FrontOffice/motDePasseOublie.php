<?php
// Mot de passe oublié : l'utilisateur donne son email et le site lui dit de contacter l'administrateur.
// C'est l'administrateur qui réinitialise le compte (BackOffice/reinitialiserMotDePasse.php).
// Aucune recherche en base ici : la réponse est la même que le compte existe ou non.
require_once '../../session.php';

$erreur = '';
$email = '';
$demande = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    $email = strtolower(trim($_POST['email'] ?? ''));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreur = 'Adresse email invalide.';
    } else {
        $demande = true;
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mot de passe oublié - AgriTwin</title>
    <link rel="stylesheet" href="../assets/style.css">
    <script>if (localStorage.getItem('theme') === 'sombre') document.documentElement.classList.add('sombre');</script>
</head>
<body class="page-auth">
<div class="auth">
<div class="auth-visuel auth-mains">
    <img src="../assets/logo-icone.png" alt="Logo AgriTwin">
    <h1>Mot de passe<br><span>oublié ?</span></h1>
    <ul>
        <li>Saisissez l'email de votre compte</li>
        <li>Contactez l'administrateur : il vous donne un mot de passe temporaire</li>
        <li>À la connexion, choisissez votre nouveau mot de passe</li>
    </ul>
</div>
<div class="carte">
    <h2>Récupérer mon compte</h2>
    <?php afficherMessage(); ?>
    <?php if ($erreur !== ''): ?>
        <p class="erreur-globale"><?= htmlspecialchars($erreur) ?></p>
    <?php endif; ?>

    <?php if ($demande): ?>
        <p class="message message-succes">Pour récupérer votre compte, veuillez contacter l'administrateur.</p>
        <p class="muted">Il vous communiquera un mot de passe temporaire. À votre prochaine connexion,
            vous devrez choisir un nouveau mot de passe personnel.</p>
    <?php else: ?>
        <form method="POST" novalidate onsubmit="return validerEmailOublie(this)">
            <?= champCsrf() ?>
            <label for="email">Email du compte</label>
            <input type="email" id="email" name="email" value="<?= htmlspecialchars($email) ?>">
            <span class="erreur" id="erreur_email"></span>

            <button type="submit">Continuer</button>
        </form>
    <?php endif; ?>
    <p><a href="connexion.php">Retour à la connexion</a></p>
</div>
</div>
<script src="../assets/validation.js"></script>
</body>
</html>
