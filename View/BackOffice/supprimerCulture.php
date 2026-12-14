<?php
// DELETE (Back Office) : refusé si la culture est encore plantée (règle CU3)
require_once '../../session.php';
require_once '../../Controller/CultureC.php';
exigerAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    $cc = new CultureC();
    if ($cc->supprimerCulture((int) ($_POST['id'] ?? 0))) {
        message('Culture supprimée.');
    } else {
        message('Suppression impossible : cette culture est encore plantée sur une parcelle ou utilisée dans une simulation.', 'erreur');
    }
}
header('Location: listeCultures.php');
exit;
