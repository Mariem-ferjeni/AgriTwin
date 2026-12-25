<?php
// Messagerie de l'administrateur : conversations de tous les agriculteurs, lecture et réponse.
// L'agriculteur choisi arrive dans l'adresse (?u=…) : il est vérifié par le serveur avant tout affichage ou envoi.
require_once '../../session.php';
require_once '../../Controller/MessagerieC.php';
exigerAdmin();
$mc = new MessagerieC();
$erreurs = [];
$brouillon = '';
$messages = [];

$conversation = false;
if (isset($_GET['u'])) {
    $conversation = $mc->getConversation((int) $_GET['u']);
    if (!$conversation) {
        message('Conversation introuvable.', 'erreur');
        header('Location: messagerie.php');
        exit;
    }
}
$idConversation = $conversation ? (int) $conversation['id_utilisateur'] : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    if (!$conversation) {
        header('Location: messagerie.php');
        exit;
    }
    // L'expéditeur vient de la session, jamais du formulaire
    $message = new Message($idConversation, $_SESSION['id'], str_replace("\r\n", "\n", $_POST['contenu'] ?? ''));
    $erreurs = $mc->validerMessage($message);
    if (empty($erreurs)) {
        $mc->envoyerMessage($message);
        header('Location: messagerie.php?u=' . $idConversation);     // évite un double envoi si la page est rechargée
        exit;
    }
    $brouillon = is_string($message->getContenu()) ? $message->getContenu() : '';
}

// READ, puis UPDATE : ouvrir une conversation marque comme lus les messages affichés de cet agriculteur
if ($conversation) {
    $messages = $mc->listeMessages($idConversation);
    $mc->marquerLus($idConversation, true, end($messages)['id_message']);
}
$conversations = $mc->listeConversations();

$titre = 'Messagerie';
$pageActive = 'messagerie';
require '../layout/back_haut.php';
?>
<div class="messagerie <?= $conversation ? 'conversation-ouverte' : '' ?>">
    <aside class="liste-conversations" id="liste-conversations" aria-label="Conversations">
        <h2><?= icone('message') ?> Conversations</h2>
        <?php if (empty($conversations)): ?>
            <p class="vide">Aucun agriculteur n'a encore écrit.</p>
        <?php endif; ?>
        <?php foreach ($conversations as $c): ?>
            <a class="ligne-conversation <?= $c['id_utilisateur'] == $idConversation ? 'actif' : '' ?> <?= $c['non_lus'] > 0 ? 'non-lue' : '' ?>"
               href="messagerie.php?u=<?= (int) $c['id_utilisateur'] ?>">
                <span class="pastille"><?= htmlspecialchars(mb_strtoupper(mb_substr($c['prenom'], 0, 1))) ?></span>
                <span class="ligne-conversation-texte">
                    <strong><?= htmlspecialchars($c['prenom'] . ' ' . $c['nom']) ?></strong>
                    <span><?= $c['de_agriculteur'] ? '' : 'Administration : ' ?><?= htmlspecialchars(mb_substr($c['dernier_message'], 0, 80)) ?></span>
                </span>
                <span class="ligne-conversation-infos">
                    <small title="<?= date('d/m/Y à H:i', $quand = strtotime($c['dernier_date'])) ?>"><?= date(date('Y-m-d') === date('Y-m-d', $quand) ? 'H:i' : 'd/m/Y', $quand) ?></small>
                    <?php if ($c['non_lus'] > 0): ?><b class="nombre-non-lus" title="Messages non lus"><?= (int) $c['non_lus'] ?></b><?php endif; ?>
                </span>
            </a>
        <?php endforeach; ?>
    </aside>
    <section class="conversation" aria-label="Conversation sélectionnée">
        <?php if ($conversation): ?>
            <header class="conversation-tete">
                <a class="bouton-sortir retour-conversations" href="messagerie.php" title="Toutes les conversations" aria-label="Toutes les conversations"><?= icone('retour') ?></a>
                <span class="pastille"><?= htmlspecialchars(mb_strtoupper(mb_substr($conversation['prenom'], 0, 1))) ?></span>
                <strong><?= htmlspecialchars($conversation['prenom'] . ' ' . $conversation['nom']) ?></strong>
            </header>
            <?php require '../partials/fil_messages.php'; ?>
        <?php else: ?>
            <p class="vide conversation-vide"><?= icone('message') ?> Choisissez une conversation pour la lire et y répondre.</p>
        <?php endif; ?>
    </section>
</div>
<link rel="stylesheet" href="../assets/messagerie.css?v=<?= filemtime(__DIR__ . '/../assets/messagerie.css') ?>">
<script src="../assets/messagerie.js?v=<?= filemtime(__DIR__ . '/../assets/messagerie.js') ?>" defer></script>
<?php require '../layout/bas.php'; ?>
