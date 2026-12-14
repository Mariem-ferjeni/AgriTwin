<?php
// Sessions, protection des pages (rôles) et protection CSRF. Inclus en haut de chaque page.
session_start();

/* ---------- Connexion / rôles ---------- */

// Enregistre l'utilisateur dans la session après une connexion réussie
function ouvrirSession($user)
{
    session_regenerate_id(true);    // nouvel identifiant de session : empêche le vol de session
    $_SESSION['id'] = $user['id_utilisateur'];
    $_SESSION['nom'] = $user['nom'];
    $_SESSION['prenom'] = $user['prenom'];
    $_SESSION['role'] = $user['role'];
}

function estConnecte()
{
    return isset($_SESSION['id']);
}

function estAdmin()
{
    return estConnecte() && $_SESSION['role'] === 'admin';
}

// Page réservée aux utilisateurs connectés
function exigerConnexion()
{
    if (!estConnecte()) {
        header('Location: ../FrontOffice/connexion.php');
        exit;
    }
    // Mot de passe temporaire donné par l'administrateur : aucune page privée n'est accessible
    // tant que l'utilisateur n'a pas choisi son propre mot de passe (vérifié en base à chaque page).
    if (doitChangerMotDePasse()) {
        header('Location: ../FrontOffice/changerMotDePasse.php');
        exit;
    }
}

// Vrai si le compte connecté a été réinitialisé par l'administrateur (colonne doit_changer_mdp)
function doitChangerMotDePasse()
{
    require_once __DIR__ . '/Controller/UtilisateurC.php';
    return estConnecte() && (new UtilisateurC())->doitChangerMotDePasse($_SESSION['id']);
}

// Page réservée aux administrateurs
function exigerAdmin()
{
    exigerConnexion();
    if (!estAdmin()) {
        header('Location: ../FrontOffice/profil.php');
        exit;
    }
}

// Page réservée aux agriculteurs (espace "Mes exploitations") : l'admin est renvoyé au Back Office
function exigerAgriculteur()
{
    exigerConnexion();
    if (estAdmin()) {
        header('Location: ../BackOffice/listeExploitations.php');
        exit;
    }
}

/* ---------- Protection CSRF ---------- */
// Un jeton secret est stocké dans la session et caché dans chaque formulaire POST.
// Un site pirate ne connaît pas ce jeton : sa requête est donc refusée.

function jetonCsrf()
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

// À placer dans chaque formulaire POST (affiche le champ caché du jeton)
function champCsrf()
{
    return '<input type="hidden" name="csrf" value="' . jetonCsrf() . '">';
}

// À appeler au début de chaque traitement POST
function verifierCsrf()
{
    if (!hash_equals(jetonCsrf(), $_POST['csrf'] ?? '')) {
        http_response_code(403);
        die('Formulaire expiré ou invalide. Revenez en arrière et rechargez la page.');
    }
}

/* ---------- Messages affichés une seule fois (après une redirection) ---------- */

function message($texte, $type = 'succes')
{
    $_SESSION['message'] = ['texte' => $texte, 'type' => $type];
}

function afficherMessage()
{
    if (isset($_SESSION['message'])) {
        $m = $_SESSION['message'];
        echo '<p class="message message-' . $m['type'] . '">' . htmlspecialchars($m['texte']) . '</p>';
        unset($_SESSION['message']);
    }
}
?>
