<?php
// DELETE (Back Office) : suppression d'une plantation
require_once '../../session.php';
require_once '../../Controller/PlantationC.php';
exigerAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    $plc = new PlantationC();
    $plc->supprimerPlantation((int) ($_POST['id'] ?? 0));
    message('Plantation supprimée.');
}
header('Location: listePlantations.php');
exit;
