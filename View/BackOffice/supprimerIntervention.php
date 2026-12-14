<?php
// DELETE (Back Office) : suppression d'une intervention
require_once '../../session.php';
require_once '../../Controller/InterventionC.php';
exigerAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    (new InterventionC())->supprimerIntervention((int) ($_POST['id'] ?? 0));
    message('Intervention supprimée.');
}
header('Location: listeInterventions.php');
exit;
