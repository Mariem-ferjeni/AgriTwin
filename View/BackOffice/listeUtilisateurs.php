<?php
// READ (Back Office) : liste de tous les utilisateurs
require_once '../../session.php';
require_once '../../Controller/UtilisateurC.php';
exigerAdmin();

$uc = new UtilisateurC();
$recherche = trim($_GET['recherche'] ?? '');
$role = $_GET['role'] ?? '';
$liste = $uc->listeUtilisateurs($recherche, $role);     // tableau filtré
$tous = $uc->listeUtilisateurs();                      // statistiques sur tous les comptes

// Petites statistiques affichées en haut de la page
$nbAdmins = 0;
foreach ($tous as $u) {
    if ($u['role'] === 'admin') {
        $nbAdmins++;
    }
}

$titre = 'Utilisateurs';
$pageActive = 'utilisateurs';
require '../layout/back_haut.php';
?>
<div class="entete-section">
    <div>
        <h2>Gestion des utilisateurs</h2>
        <p>Ajoutez, modifiez ou supprimez les comptes de la plateforme.</p>
    </div>
    <a class="bouton" href="ajouterUtilisateur.php"><?= icone('ajouter') ?> Ajouter un utilisateur</a>
</div>

<div class="stats">
    <div class="stat"><div class="stat-icone"><?= icone('utilisateurs') ?></div>
        <div><strong><?= count($tous) ?></strong><span>Utilisateurs</span></div></div>
    <div class="stat"><div class="stat-icone"><?= icone('utilisateur') ?></div>
        <div><strong><?= $nbAdmins ?></strong><span>Administrateurs</span></div></div>
    <div class="stat"><div class="stat-icone"><?= icone('exploitation') ?></div>
        <div><strong><?= count($tous) - $nbAdmins ?></strong><span>Agriculteurs</span></div></div>
</div>

<form class="filtres" method="GET">
    <div class="champ-recherche">
        <?= icone('chercher') ?>
        <input type="text" name="recherche" value="<?= htmlspecialchars($recherche) ?>" placeholder="Rechercher par nom, prénom ou email…">
    </div>
    <select name="role">
        <option value="">Tous les rôles</option>
        <option value="agriculteur" <?= $role === 'agriculteur' ? 'selected' : '' ?>>Agriculteurs</option>
        <option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>Administrateurs</option>
    </select>
    <button type="submit">Rechercher</button>
    <?php if ($recherche !== '' || $role !== ''): ?><a class="action" href="listeUtilisateurs.php">Effacer</a><?php endif; ?>
</form>

<?php if (empty($liste)): ?>
    <p class="carte vide">Aucun utilisateur trouvé.</p>
<?php else: ?>
<div class="tableau">
<table>
    <tr>
        <th>ID</th>
        <th>Nom et prénom</th>
        <th>Email</th>
        <th>Téléphone</th>
        <th>Rôle</th>
        <th>Actions</th>
    </tr>
    <?php foreach ($liste as $u): ?>
        <tr>
            <td><?= $u['id_utilisateur'] ?></td>
            <td><strong><?= htmlspecialchars($u['nom'] . ' ' . $u['prenom']) ?></strong></td>
            <td><?= htmlspecialchars($u['email']) ?></td>
            <td><?= htmlspecialchars($u['telephone']) ?></td>
            <td><span class="badge badge-<?= $u['role'] ?>"><?= $u['role'] ?></span>
                <?php if ($u['doit_changer_mdp']): ?><span class="badge badge-terre" title="Mot de passe temporaire : doit être changé à la prochaine connexion">mot de passe à changer</span><?php endif; ?></td>
            <td>
                <a class="action" href="modifierUtilisateur.php?id=<?= $u['id_utilisateur'] ?>"><?= icone('modifier') ?> Modifier</a>
                <?php if ($u['id_utilisateur'] != $_SESSION['id']): ?>
                <!-- Mot de passe oublié : crée un mot de passe temporaire, affiché une seule fois -->
                <form method="POST" action="reinitialiserMotDePasse.php" class="en-ligne"
                      onsubmit="return confirm('Réinitialiser le mot de passe de cet utilisateur ? Son mot de passe actuel ne fonctionnera plus.')">
                    <?= champCsrf() ?>
                    <input type="hidden" name="id" value="<?= $u['id_utilisateur'] ?>">
                    <button type="submit" class="action"><?= icone('utilisateur') ?> Réinitialiser le mot de passe</button>
                </form>
                <?php endif; ?>
                <form method="POST" action="supprimerUtilisateur.php" class="en-ligne"
                      onsubmit="return confirm('Supprimer cet utilisateur et toutes ses exploitations ?')">
                    <?= champCsrf() ?>
                    <input type="hidden" name="id" value="<?= $u['id_utilisateur'] ?>">
                    <button type="submit" class="action supprimer"><?= icone('supprimer') ?> Supprimer</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
</table>
</div>
<?php endif; ?>
<?php require '../layout/bas.php'; ?>
