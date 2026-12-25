<?php
// Messagerie de l'agriculteur : sa conversation privée avec l'administration (CREATE, READ, UPDATE « lu »).
// Aucun identifiant n'est lu dans l'adresse ou le formulaire : tout vient de la session.
require_once '../../session.php';
require_once '../../Controller/MessagerieC.php';
exigerAgriculteur();
$mc = new MessagerieC();
$idConversation = (int) $_SESSION['id'];     // règle : seulement SA conversation
$erreurs = [];
$brouillon = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    // Le navigateur envoie \r\n à chaque retour à la ligne : on garde \n (même compte de caractères que la page)
    $message = new Message($idConversation, $_SESSION['id'], str_replace("\r\n", "\n", $_POST['contenu'] ?? ''));
    $erreurs = $mc->validerMessage($message);
    if (empty($erreurs)) {
        $mc->envoyerMessage($message);
        header('Location: messagerie.php');     // évite un double envoi si la page est rechargée
        exit;
    }
    $brouillon = is_string($message->getContenu()) ? $message->getContenu() : '';
}

// READ, puis UPDATE : ouvrir la conversation marque comme lues les réponses affichées
$messages = $mc->listeMessages($idConversation);
if (!empty($messages)) {
    $mc->marquerLus($idConversation, false, end($messages)['id_message']);
}

$titre = 'Messagerie';
$pageActive = 'messagerie';
require '../layout/front_haut.php';
?>
<div class="entete-section">
    <div>
        <h2><?= icone('message') ?> Messagerie</h2>
        <p>Votre conversation privée avec l'administration d'AgriTwin.</p>
    </div>
</div>
<div class="messagerie messagerie-simple">
    <section class="conversation" aria-label="Conversation avec l'administration">
        <header class="conversation-tete">
            <span class="pastille"><?= icone('utilisateurs') ?></span>
            <strong>Administration AgriTwin</strong>
        </header>
        <?php require '../partials/fil_messages.php'; ?>
    </section>
</div>
<link rel="stylesheet" href="../assets/messagerie.css?v=<?= filemtime(__DIR__ . '/../assets/messagerie.css') ?>">
<script src="../assets/messagerie.js?v=<?= filemtime(__DIR__ . '/../assets/messagerie.js') ?>" defer></script>
<?php require '../layout/bas.php'; ?>
