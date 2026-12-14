<?php
// Bonus Module 6 : page « Notifications », partagée par le Front Office et le Back Office.
// Variable attendue : $haut = 'front_haut' ou 'back_haut' (mise en page à utiliser)
$nc = new NotificationC();

// DELETE : une notification (id) ou toutes les notifications déjà lues (id = 0) — seulement les siennes
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    $id = (int) ($_POST['id'] ?? 0);
    $nc->supprimer($id, $_SESSION['id']);
    message($id > 0 ? 'Notification supprimée.' : 'Notifications lues supprimées.');
    header('Location: notifications.php');
    exit;
}

// READ, puis UPDATE : ouvrir la page marque tout comme lu (les nouvelles restent en évidence cette fois-ci)
$liste = $nc->listeNotifications($_SESSION['id']);
$nc->marquerLues($_SESSION['id']);
$nouvelles = count(array_filter($liste, fn($n) => !$n['lue']));

$titre = 'Notifications';
$pageActive = 'notifications';
require "../layout/$haut.php";
?>
<div class="entete-section">
    <div>
        <h2><?= icone('cloche') ?> Notifications</h2>
        <p><?= $nouvelles ?> nouvelle(s) · <?= count($liste) ?> au total. Cliquez sur une notification pour ouvrir la page concernée.</p>
    </div>
    <?php if (count($liste) > $nouvelles): ?>
        <form method="POST" onsubmit="return confirm('Supprimer toutes les notifications déjà lues ?')">
            <?= champCsrf() ?>
            <input type="hidden" name="id" value="0">
            <button type="submit" class="bouton bouton-clair"><?= icone('supprimer') ?> Effacer les notifications lues</button>
        </form>
    <?php endif; ?>
</div>

<?php if (empty($liste)): ?>
    <p class="carte vide">Aucune notification pour le moment.</p>
<?php else: ?>
<ul class="liste-notifications">
    <?php foreach ($liste as $n): ?>
        <li class="<?= $n['lue'] ? '' : 'nouvelle' ?>">
            <span class="icone-notif"><?= icone('cloche') ?></span>
            <div>
                <a href="<?= htmlspecialchars($n['lien']) ?>"><?= htmlspecialchars($n['message']) ?></a>
                <small><?= date('d/m/Y à H:i', strtotime($n['date_creation'])) ?><?= $n['lue'] ? '' : ' · nouvelle' ?></small>
            </div>
            <form method="POST" class="en-ligne">
                <?= champCsrf() ?>
                <input type="hidden" name="id" value="<?= $n['id_notification'] ?>">
                <button type="submit" class="action supprimer" title="Supprimer"><?= icone('supprimer') ?></button>
            </form>
        </li>
    <?php endforeach; ?>
</ul>
<?php endif; ?>
<?php require '../layout/bas.php'; ?>
