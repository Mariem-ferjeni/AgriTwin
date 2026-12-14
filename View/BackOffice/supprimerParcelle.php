<?php
// DELETE (Back Office) : suppression d'une parcelle (ses interventions sont supprimées en cascade)
require_once '../../session.php';
require_once '../../Controller/ParcelleC.php';
exigerAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    $pc = new ParcelleC();
    $pc->supprimerParcelle((int) ($_POST['id'] ?? 0));
    message('Parcelle supprimée avec ses interventions, plantations et simulations.');
}
header('Location: listeParcelles.php');
exit;
