<?php
// DELETE (Back Office) : suppression d'une action agricole
require_once '../../session.php';
require_once '../../Controller/ActionAgricoleC.php';
exigerAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    (new ActionAgricoleC())->supprimerAction((int) ($_POST['id'] ?? 0));
    message('Action supprimée.');
}
header('Location: listeActions.php');
exit;
