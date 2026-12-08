<?php
// DELETE (Back Office) : suppression d'une simulation
require_once '../../session.php';
require_once '../../Controller/SimulationC.php';
exigerAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    (new SimulationC())->supprimerSimulation((int) ($_POST['id'] ?? 0));
    message('Simulation supprimée.');
}
header('Location: listeSimulations.php');
exit;
