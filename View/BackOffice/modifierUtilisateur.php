<?php
// UPDATE (Back Office) : l'administrateur modifie un utilisateur
require_once '../../session.php';
require_once '../../Controller/UtilisateurC.php';
exigerAdmin();

$uc = new UtilisateurC();
$id = (int) ($_GET['id'] ?? 0);
$user = $uc->getUtilisateur($id);
if (!$user) {
    message('Utilisateur introuvable.', 'erreur');
    header('Location: listeUtilisateurs.php');
    exit;
}
$erreurs = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    $utilisateur = new Utilisateur(
        trim($_POST['nom'] ?? ''),
        trim($_POST['prenom'] ?? ''),
        strtolower(trim($_POST['email'] ?? '')),
        $_POST['mot_de_passe'] ?? '',
        trim($_POST['telephone'] ?? ''),
        $_POST['role'] ?? ''
    );
    $erreurs = $uc->validerUtilisateur($utilisateur, false, $id);

    // Règle métier : un administrateur ne peut pas retirer son propre rôle admin
    if ($id == $_SESSION['id'] && $utilisateur->getRole() !== 'admin') {
        $erreurs['role'] = 'Vous ne pouvez pas retirer votre propre rôle administrateur.';
    }

    if (empty($erreurs)) {
        $uc->modifierUtilisateur($utilisateur, $id);
        message('Utilisateur modifié.');
        header('Location: listeUtilisateurs.php');
        exit;
    }
    // En cas d'erreur, on réaffiche ce qui a été saisi
    $user['nom'] = $utilisateur->getNom();
    $user['prenom'] = $utilisateur->getPrenom();
    $user['email'] = $utilisateur->getEmail();
    $user['telephone'] = $utilisateur->getTelephone();
    $user['role'] = $utilisateur->getRole();
}

$titre = 'Modifier un utilisateur';
$pageActive = 'utilisateurs';
require '../layout/back_haut.php';
?>
<div class="carte carte-form">
    <h2>Utilisateur n°<?= $id ?></h2>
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

        <div class="ligne-form">
            <div>
                <label for="telephone">Téléphone (facultatif)</label>
                <input type="text" id="telephone" name="telephone" value="<?= htmlspecialchars($user['telephone']) ?>">
                <span class="erreur" id="erreur_telephone"><?= $erreurs['telephone'] ?? '' ?></span>
            </div>
            <div>
                <label for="role">Rôle</label>
                <select id="role" name="role">
                    <option value="agriculteur" <?= $user['role'] === 'agriculteur' ? 'selected' : '' ?>>Agriculteur</option>
                    <option value="admin" <?= $user['role'] === 'admin' ? 'selected' : '' ?>>Administrateur</option>
                </select>
                <span class="erreur" id="erreur_role"><?= $erreurs['role'] ?? '' ?></span>
            </div>
        </div>

        <label for="mot_de_passe">Nouveau mot de passe (laisser vide pour ne pas le changer)</label>
        <input type="password" id="mot_de_passe" name="mot_de_passe">
        <span class="erreur" id="erreur_mot_de_passe"><?= $erreurs['mot_de_passe'] ?? '' ?></span>

        <div class="actions-form">
            <a class="bouton bouton-clair" href="listeUtilisateurs.php">Annuler</a>
            <button type="submit">Enregistrer</button>
        </div>
    </form>
</div>
<?php require '../layout/bas.php'; ?>
