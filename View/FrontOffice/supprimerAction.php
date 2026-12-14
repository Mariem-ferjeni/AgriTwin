<?php
// DELETE (Front Office) : suppression d'une action d'une de SES observations
require_once '../../session.php';
require_once '../../Controller/ActionAgricoleC.php';
exigerAgriculteur();

$retour = 'journal.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    $ac = new ActionAgricoleC();
    $a = $ac->getAction((int) ($_POST['id'] ?? 0), $_SESSION['id']);     // vérification du propriétaire
    if ($a) {
        $ac->supprimerAction($a['id_action']);
        message('Action supprimée.');
        $retour = 'observation.php?id=' . $a['id_observation'];
    } else {
        message('Action introuvable.', 'erreur');
    }
}
header('Location: ' . $retour);
exit;
