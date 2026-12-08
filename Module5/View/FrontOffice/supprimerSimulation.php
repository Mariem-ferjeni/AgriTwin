<?php
// DELETE (Front Office) : suppression d'une simulation d'une de SES parcelles
require_once '../../session.php';
require_once '../../Controller/SimulationC.php';
exigerAgriculteur();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    $smc = new SimulationC();
    $id = (int) ($_POST['id'] ?? 0);
    if ($smc->getSimulation($id, $_SESSION['id'])) {     // vérification du propriétaire
        $smc->supprimerSimulation($id);
        message('Simulation supprimée.');
    } else {
        message('Simulation introuvable.', 'erreur');
    }
}
header('Location: mesSimulations.php');
exit;
