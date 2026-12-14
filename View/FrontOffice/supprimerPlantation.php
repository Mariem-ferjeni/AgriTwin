<?php
// DELETE (Front Office) : suppression d'une plantation d'une de SES parcelles
require_once '../../session.php';
require_once '../../Controller/PlantationC.php';
exigerAgriculteur();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    $plc = new PlantationC();
    $id = (int) ($_POST['id'] ?? 0);
    if ($plc->getPlantation($id, $_SESSION['id'])) {     // vérification du propriétaire
        $plc->supprimerPlantation($id);
        message('Plantation supprimée.');
    } else {
        message('Plantation introuvable.', 'erreur');
    }
}
header('Location: mesPlantations.php');
exit;
