<?php
// CREATE (Back Office) : l'administrateur ajoute un utilisateur et choisit son rôle
require_once '../../session.php';
require_once '../../Controller/UtilisateurC.php';
exigerAdmin();

$erreurs = [];
$nom = $prenom = $email = $telephone = '';
$role = 'agriculteur';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    $nom = trim($_POST['nom'] ?? '');
    $prenom = trim($_POST['prenom'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $telephone = trim($_POST['telephone'] ?? '');
    $role = $_POST['role'] ?? '';

    $utilisateur = new Utilisateur($nom, $prenom, $email, $_POST['mot_de_passe'] ?? '', $telephone, $role);
    $uc = new UtilisateurC();
    $erreurs = $uc->validerUtilisateur($utilisateur, true);

    if (empty($erreurs)) {
        $uc->ajouterUtilisateur($utilisateur);
        message('Utilisateur ajouté.');
        header('Location: listeUtilisateurs.php');
        exit;
    }
}

$titre = 'Ajouter un utilisateur';
$pageActive = 'utilisateurs';
require '../layout/back_haut.php';
?>
<div class="carte carte-form">
    <h2>Nouvel utilisateur</h2>
    <form method="POST" novalidate onsubmit="return validerUtilisateur(this)">
        <?= champCsrf() ?>
        <div class="ligne-form">
            <div>
                <label for="nom">Nom</label>
                <input type="text" id="nom" name="nom" value="<?= htmlspecialchars($nom) ?>">
                <span class="erreur" id="erreur_nom"><?= $erreurs['nom'] ?? '' ?></span>
            </div>
            <div>
                <label for="prenom">Prénom</label>
                <input type="text" id="prenom" name="prenom" value="<?= htmlspecialchars($prenom) ?>">
                <span class="erreur" id="erreur_prenom"><?= $erreurs['prenom'] ?? '' ?></span>
            </div>
        </div>

        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="<?= htmlspecialchars($email) ?>">
        <span class="erreur" id="erreur_email"><?= $erreurs['email'] ?? '' ?></span>

        <div class="ligne-form">
            <div>
                <label for="telephone">Téléphone (facultatif)</label>
                <input type="text" id="telephone" name="telephone" value="<?= htmlspecialchars($telephone) ?>">
                <span class="erreur" id="erreur_telephone"><?= $erreurs['telephone'] ?? '' ?></span>
            </div>
            <div>
                <label for="role">Rôle</label>
                <select id="role" name="role">
                    <option value="agriculteur" <?= $role === 'agriculteur' ? 'selected' : '' ?>>Agriculteur</option>
                    <option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>Administrateur</option>
                </select>
                <span class="erreur" id="erreur_role"><?= $erreurs['role'] ?? '' ?></span>
            </div>
        </div>

        <label for="mot_de_passe">Mot de passe (8 caractères, une lettre et un chiffre)</label>
        <input type="password" id="mot_de_passe" name="mot_de_passe" data-obligatoire="oui">
        <span class="erreur" id="erreur_mot_de_passe"><?= $erreurs['mot_de_passe'] ?? '' ?></span>

        <div class="actions-form">
            <a class="bouton bouton-clair" href="listeUtilisateurs.php">Annuler</a>
            <button type="submit">Ajouter</button>
        </div>
    </form>
</div>
<?php require '../layout/bas.php'; ?>
