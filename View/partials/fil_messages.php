<?php
// Messagerie : bulles de la conversation + zone de saisie, communes au Front Office et au Back Office.
// Variables attendues : $messages, $erreurs, $brouillon (texte à garder si l'envoi est refusé).
// « Moi » = le côté de la personne connectée : l'agriculteur, ou l'administration.
?>
<div class="fil-messages" id="fil-messages" tabindex="0" role="log" aria-label="Historique des messages">
    <?php if (empty($messages)): ?>
        <p class="vide">Aucun message pour le moment. Écrivez le premier !</p>
    <?php endif; ?>
    <?php foreach ($messages as $m):
        $moi = estAdmin() ? !$m['de_agriculteur'] : (bool) $m['de_agriculteur'];
        if ($m['de_agriculteur']) {
            $auteur = $moi ? 'Vous' : $m['expediteur_prenom'];
        } else {
            $auteur = $m['id_expediteur'] == $_SESSION['id'] ? 'Vous' : 'Administration';
        }
        $nouveau = !$moi && !$m['lu'];     // reçu et pas encore lu avant l'ouverture de cette page
    ?>
        <article class="message-bulle <?= $moi ? 'message-moi' : 'message-recu' ?> <?= $nouveau ? 'message-nouveau' : '' ?>" data-id="<?= (int) $m['id_message'] ?>">
            <p><?= nl2br(htmlspecialchars($m['contenu'])) ?></p>
            <small><?= htmlspecialchars($auteur) ?> · <?= date('d/m/Y à H:i', strtotime($m['date_envoi'])) ?><?= $nouveau ? ' · nouveau' : '' ?></small>
        </article>
    <?php endforeach; ?>
</div>
<form method="POST" class="saisie-message" id="saisie-message">
    <?= champCsrf() ?>
    <div class="saisie-champ">
        <textarea id="contenu" name="contenu" rows="1" maxlength="<?= MessagerieC::LONGUEUR_MAX ?>" required
                  aria-label="Votre message" placeholder="Votre message…"><?= htmlspecialchars($brouillon) ?></textarea>
        <span class="erreur" role="alert"><?= htmlspecialchars(implode(' ', $erreurs)) ?></span>
    </div>
    <button type="submit" title="Envoyer"><?= icone('envoyer') ?> <span>Envoyer</span></button>
</form>
