<?php
// Point d'entrée de Grigori, l'assistant d'AgriTwin : la fenêtre de discussion envoie la question ici (POST, en arrière-plan)
// et reçoit la réponse au format JSON. Accessible aux visiteurs comme aux utilisateurs connectés.
// L'assistant n'écrit jamais dans la base. Pour « combien… ? », il compte en lecture seule les données
// de l'utilisateur connecté (ou toute la plateforme pour l'administrateur).
require_once '../../session.php';
require_once '../../Controller/AssistantC.php';

header('Content-Type: application/json; charset=utf-8');

// Renvoie une erreur JSON et arrête le script
function erreurAssistant($code, $texte)
{
    http_response_code($code);
    echo json_encode(['erreur' => $texte], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    erreurAssistant(405, 'Méthode non autorisée.');
}
// Même protection CSRF que les formulaires du site (jeton de session)
if (!hash_equals(jetonCsrf(), $_POST['csrf'] ?? '')) {
    erreurAssistant(403, 'Votre session a expiré : rechargez la page.');
}
// Limite simple : 20 questions par minute et par session (évite les abus)
$_SESSION['assistant'] = array_filter($_SESSION['assistant'] ?? [], fn($t) => $t > time() - 60);
if (count($_SESSION['assistant']) >= 20) {
    erreurAssistant(429, 'Trop de questions en peu de temps : patientez une minute.');
}
$_SESSION['assistant'][] = time();

// Le rôle et l'identifiant viennent de la session, jamais du navigateur.
// Un compte qui doit encore changer son mot de passe temporaire est traité comme un visiteur.
$role = estAdmin() ? 'admin' : (estConnecte() ? 'agriculteur' : 'visiteur');
// Depuis la page d'accueil publique, Grigori répond comme à un visiteur. Ce paramètre peut seulement
// retirer des droits (jamais en donner) : il n'y a donc aucun risque à le recevoir du navigateur.
if ((estConnecte() && doitChangerMotDePasse()) || !empty($_POST['public'])) {
    $role = 'visiteur';
}
$idUtilisateur = $role === 'visiteur' ? 0 : (int) $_SESSION['id'];

echo json_encode((new AssistantC())->repondre($_POST['question'] ?? '', $role, $idUtilisateur), JSON_UNESCAPED_UNICODE);
