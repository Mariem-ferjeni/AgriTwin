<?php
// Back Office : l'administrateur réinitialise le mot de passe d'un utilisateur.
// Un mot de passe temporaire aléatoire est créé, enregistré HACHÉ, et affiché UNE SEULE FOIS ici
// (jamais gardé en clair : ni en base, ni en session, ni dans un fichier). L'utilisateur devra le changer
// à sa prochaine connexion. L'administrateur ne voit jamais l'ancien mot de passe.
require_once '../../session.php';
require_once '../../Controller/UtilisateurC.php';
exigerAdmin();

// Action réservée au formulaire POST de la liste (jeton CSRF obligatoire)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: listeUtilisateurs.php');
    exit;
}
verifierCsrf();

$uc = new UtilisateurC();
$id = (int) ($_POST['id'] ?? 0);
$user = $uc->getUtilisateur($id);
if (!$user) {
    message('Utilisateur introuvable.', 'erreur');
    header('Location: listeUtilisateurs.php');
    exit;
}
// Son propre mot de passe se change dans le profil, pas ici
if ($id === (int) $_SESSION['id']) {
    message('Pour votre propre compte, changez le mot de passe depuis votre profil.', 'erreur');
    header('Location: listeUtilisateurs.php');
    exit;
}
$temporaire = $uc->reinitialiserParAdmin($id);
if ($temporaire === false) {
    message('La réinitialisation a échoué.', 'erreur');
    header('Location: listeUtilisateurs.php');
    exit;
}

// La page ne doit pas rester dans le cache du navigateur
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');

$titre = 'Mot de passe temporaire';
$pageActive = 'utilisateurs';
require '../layout/back_haut.php';
?>
<div class="carte carte-form">
    <h2><?= icone('utilisateur') ?> Mot de passe réinitialisé</h2>
    <p>Compte : <strong><?= htmlspecialchars($user['nom'] . ' ' . $user['prenom']) ?></strong>
        (<?= htmlspecialchars($user['email']) ?>)</p>

    <p class="muted">Mot de passe temporaire à communiquer à l'utilisateur :</p>
    <p class="mdp-temporaire" id="mdp-temporaire"><?= htmlspecialchars($temporaire) ?></p>

    <p class="erreur-globale">Notez-le maintenant : il n'est affiché qu'une seule fois et il n'est enregistré
        nulle part en clair. Si vous quittez cette page sans l'avoir noté, il faudra réinitialiser à nouveau.</p>
    <ul class="infos">
        <li>L'ancien mot de passe ne fonctionne plus.</li>
        <li>À sa prochaine connexion, l'utilisateur devra choisir un nouveau mot de passe personnel.</li>
        <li>Après ce changement, le mot de passe temporaire ne fonctionnera plus.</li>
    </ul>
    <div class="actions-form">
        <a class="bouton" href="listeUtilisateurs.php">Retour à la liste</a>
    </div>
</div>
<?php require '../layout/bas.php'; ?>
