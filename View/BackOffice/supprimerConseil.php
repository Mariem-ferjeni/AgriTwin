<?php
// DELETE (Back Office) : suppression d'un conseil
require_once '../../session.php';
require_once '../../Controller/ConseilAgricoleC.php';
exigerAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    (new ConseilAgricoleC())->supprimerConseil((int) ($_POST['id'] ?? 0));
    message('Conseil supprimé.');
}
header('Location: listeConseils.php');
exit;
