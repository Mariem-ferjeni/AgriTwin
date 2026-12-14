<?php
// CREATE (Front Office) : un visiteur crée son compte agriculteur
require_once '../../session.php';
require_once '../../Controller/UtilisateurC.php';

$erreurs = [];
$nom = $prenom = $email = $telephone = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    $nom = trim($_POST['nom'] ?? '');
    $prenom = trim($_POST['prenom'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $telephone = trim($_POST['telephone'] ?? '');
    $motDePasse = $_POST['mot_de_passe'] ?? '';
    $confirmation = $_POST['confirmation'] ?? '';

    // Le rôle est toujours "agriculteur" : il ne vient jamais du formulaire
    $utilisateur = new Utilisateur($nom, $prenom, $email, $motDePasse, $telephone, 'agriculteur');

    $uc = new UtilisateurC();
    $erreurs = $uc->validerUtilisateur($utilisateur, true);
    if ($motDePasse !== $confirmation) {
        $erreurs['confirmation'] = 'Les deux mots de passe ne sont pas identiques.';
    }

    if (empty($erreurs)) {
        $uc->ajouterUtilisateur($utilisateur);
        message('Compte créé. Vous pouvez vous connecter.');
        header('Location: connexion.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription - AgriTwin</title>
    <link rel="stylesheet" href="../assets/style.css">
    <script>if (localStorage.getItem('theme') === 'sombre') document.documentElement.classList.add('sombre');</script>
</head>
<body class="page-auth">
<div class="auth">
<div class="auth-visuel auth-mains">
    <img src="../assets/logo-icone.png" alt="Logo AgriTwin">
    <h1>Rejoignez<br><span>AgriTwin</span></h1>
    <ul>
        <li>Inscription gratuite</li>
        <li>Mot de passe protégé (haché)</li>
        <li>Profil modifiable à tout moment</li>
    </ul>
</div>
<div class="carte">
    <h2>Créer un compte agriculteur</h2>

    <form method="POST" novalidate onsubmit="return validerUtilisateur(this)">
        <?= champCsrf() ?>
        <label for="nom">Nom</label>
        <input type="text" id="nom" name="nom" value="<?= htmlspecialchars($nom) ?>">
        <span class="erreur" id="erreur_nom"><?= $erreurs['nom'] ?? '' ?></span>

        <label for="prenom">Prénom</label>
        <input type="text" id="prenom" name="prenom" value="<?= htmlspecialchars($prenom) ?>">
        <span class="erreur" id="erreur_prenom"><?= $erreurs['prenom'] ?? '' ?></span>

        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="<?= htmlspecialchars($email) ?>">
        <span class="erreur" id="erreur_email"><?= $erreurs['email'] ?? '' ?></span>

        <label for="telephone">Téléphone (facultatif)</label>
        <input type="text" id="telephone" name="telephone" value="<?= htmlspecialchars($telephone) ?>">
        <span class="erreur" id="erreur_telephone"><?= $erreurs['telephone'] ?? '' ?></span>

        <label for="mot_de_passe">Mot de passe (8 caractères, une lettre et un chiffre)</label>
        <input type="password" id="mot_de_passe" name="mot_de_passe" data-obligatoire="oui">
        <span class="erreur" id="erreur_mot_de_passe"><?= $erreurs['mot_de_passe'] ?? '' ?></span>

        <label for="confirmation">Confirmer le mot de passe</label>
        <input type="password" id="confirmation" name="confirmation">
        <span class="erreur" id="erreur_confirmation"><?= $erreurs['confirmation'] ?? '' ?></span>

        <button type="submit">Créer mon compte</button>
    </form>
    <p>Déjà inscrit ? <a href="connexion.php">Se connecter</a></p>
</div>
</div>
<script src="../assets/validation.js"></script>
</body>
</html>
