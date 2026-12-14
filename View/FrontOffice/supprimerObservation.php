<?php
// DELETE (Front Office) : suppression d'une de SES observations (ses actions partent en cascade)
require_once '../../session.php';
require_once '../../Controller/ObservationC.php';
exigerAgriculteur();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    $oc = new ObservationC();
    $o = $oc->getObservation((int) ($_POST['id'] ?? 0), $_SESSION['id']);     // vérification du propriétaire
    if ($o) {
        $oc->supprimerObservation($o);
        message('Observation supprimée avec ses ' . $o['nb_actions'] . ' action(s).');
    } else {
        message('Observation introuvable.', 'erreur');
    }
}
header('Location: journal.php');
exit;
