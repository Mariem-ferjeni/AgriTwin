<?php
// READ + UPDATE (Front Office) : l'utilisateur connecté consulte et modifie son propre compte
require_once '../../session.php';
require_once '../../Controller/UtilisateurC.php';
exigerConnexion();

$uc = new UtilisateurC();
$id = $_SESSION['id'];
$user = $uc->getUtilisateur($id);
if (!$user) {                       // compte supprimé entre-temps
    header('Location: deconnexion.php');
    exit;
}
$erreurs = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    // Le rôle ne change pas : on garde celui de la base
    $utilisateur = new Utilisateur(
        trim($_POST['nom'] ?? ''),
        trim($_POST['prenom'] ?? ''),
        strtolower(trim($_POST['email'] ?? '')),
        $_POST['mot_de_passe'] ?? '',
        trim($_POST['telephone'] ?? ''),
        $user['role']
    );
    $erreurs = $uc->validerUtilisateur($utilisateur, false, $id);

    if (empty($erreurs)) {
        $uc->modifierUtilisateur($utilisateur, $id);
        $_SESSION['nom'] = $utilisateur->getNom();
        $_SESSION['prenom'] = $utilisateur->getPrenom();
        message('Votre profil a été mis à jour.');
        header('Location: profil.php');
        exit;
    }
    // En cas d'erreur, on réaffiche ce que l'utilisateur a saisi
    $user['nom'] = $utilisateur->getNom();
    $user['prenom'] = $utilisateur->getPrenom();
    $user['email'] = $utilisateur->getEmail();
    $user['telephone'] = $utilisateur->getTelephone();
}

$titre = 'Mon profil';
$pageActive = 'profil';
require '../layout/front_haut.php';
?>
<div class="carte carte-form">
    <div class="avatar"><?= htmlspecialchars(mb_strtoupper(mb_substr($user['prenom'], 0, 1))) ?></div>
    <h2>Mon profil</h2>
    <p>Rôle : <span class="badge badge-<?= $user['role'] ?>"><?= $user['role'] ?></span></p>

    <form method="POST" novalidate onsubmit="return validerUtilisateur(this)">
        <?= champCsrf() ?>
        <div class="ligne-form">
            <div>
                <label for="nom">Nom</label>
                <input type="text" id="nom" name="nom" value="<?= htmlspecialchars($user['nom']) ?>">
                <span class="erreur" id="erreur_nom"><?= $erreurs['nom'] ?? '' ?></span>
            </div>
            <div>
                <label for="prenom">Prénom</label>
                <input type="text" id="prenom" name="prenom" value="<?= htmlspecialchars($user['prenom']) ?>">
                <span class="erreur" id="erreur_prenom"><?= $erreurs['prenom'] ?? '' ?></span>
            </div>
        </div>

        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="<?= htmlspecialchars($user['email']) ?>">
        <span class="erreur" id="erreur_email"><?= $erreurs['email'] ?? '' ?></span>

        <label for="telephone">Téléphone</label>
        <input type="text" id="telephone" name="telephone" value="<?= htmlspecialchars($user['telephone']) ?>">
        <span class="erreur" id="erreur_telephone"><?= $erreurs['telephone'] ?? '' ?></span>

        <label for="mot_de_passe">Nouveau mot de passe (laisser vide pour ne pas le changer)</label>
        <input type="password" id="mot_de_passe" name="mot_de_passe">
        <span class="erreur" id="erreur_mot_de_passe"><?= $erreurs['mot_de_passe'] ?? '' ?></span>

        <button type="submit">Enregistrer</button>
    </form>
</div>
<?php require '../layout/bas.php'; ?>
