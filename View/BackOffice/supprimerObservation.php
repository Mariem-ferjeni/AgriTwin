<?php
// DELETE (Back Office) : suppression d'une observation (ses actions partent en cascade, sa photo est effacée)
require_once '../../session.php';
require_once '../../Controller/ObservationC.php';
exigerAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    $oc = new ObservationC();
    $o = $oc->getObservation((int) ($_POST['id'] ?? 0));
    if ($o) {
        $oc->supprimerObservation($o);
        message('Observation supprimée avec ses ' . $o['nb_actions'] . ' action(s).');
    }
}
header('Location: listeObservations.php');
exit;
