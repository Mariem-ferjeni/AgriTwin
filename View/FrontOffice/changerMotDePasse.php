<?php
// Changement OBLIGATOIRE du mot de passe après une réinitialisation par l'administrateur.
// Tant que ce formulaire n'est pas validé, exigerConnexion() renvoie ici depuis toutes les pages privées.
require_once '../../session.php';
require_once '../../Controller/UtilisateurC.php';

if (!estConnecte()) {
    header('Location: connexion.php');
    exit;
}
$uc = new UtilisateurC();
$accueil = estAdmin() ? '../BackOffice/listeUtilisateurs.php' : 'mesExploitations.php';
// Page réservée aux comptes réinitialisés : les autres changent leur mot de passe dans leur profil
if (!$uc->doitChangerMotDePasse($_SESSION['id'])) {
    header('Location: ' . $accueil);
    exit;
}

$erreurs = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    $mdp = $_POST['mot_de_passe'] ?? '';
    $erreurs = $uc->validerChangementMotDePasse($_SESSION['id'], $mdp, $_POST['confirmation'] ?? '');
    if (empty($erreurs)) {
        $uc->changerMotDePasseObligatoire($_SESSION['id'], $mdp);     // haché avec password_hash
        session_regenerate_id(true);                                  // nouvel identifiant de session
        message('Mot de passe modifié. Bienvenue sur AgriTwin.');
        header('Location: ' . $accueil);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nouveau mot de passe - AgriTwin</title>
    <link rel="stylesheet" href="../assets/style.css">
    <script>if (localStorage.getItem('theme') === 'sombre') document.documentElement.classList.add('sombre');</script>
</head>
<body class="page-auth">
<div class="auth">
<div class="auth-visuel auth-mains">
    <img src="../assets/logo-icone.png" alt="Logo AgriTwin">
    <h1>Nouveau<br><span>mot de passe</span></h1>
    <ul>
        <li>Au moins 8 caractères</li>
        <li>Au moins une lettre et un chiffre</li>
        <li>Différent du mot de passe temporaire</li>
    </ul>
</div>
<div class="carte">
    <h2>Bonjour <?= htmlspecialchars($_SESSION['prenom']) ?></h2>
    <p class="muted">Votre compte a été réinitialisé par l'administrateur. Pour continuer, choisissez
        votre mot de passe personnel : le mot de passe temporaire ne fonctionnera plus ensuite.</p>

    <form method="POST" novalidate onsubmit="return validerNouveauMotDePasse(this)">
        <?= champCsrf() ?>
        <label for="mot_de_passe">Nouveau mot de passe</label>
        <input type="password" id="mot_de_passe" name="mot_de_passe" autocomplete="new-password">
        <span class="erreur" id="erreur_mot_de_passe"><?= $erreurs['mot_de_passe'] ?? '' ?></span>

        <label for="confirmation">Confirmer le mot de passe</label>
        <input type="password" id="confirmation" name="confirmation" autocomplete="new-password">
        <span class="erreur" id="erreur_confirmation"><?= $erreurs['confirmation'] ?? '' ?></span>

        <button type="submit">Enregistrer</button>
    </form>
    <p><a href="deconnexion.php">Se déconnecter</a></p>
</div>
</div>
<script src="../assets/validation.js"></script>
</body>
</html>
