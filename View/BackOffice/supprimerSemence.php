<?php
// DELETE (Back Office) : refusé si la semence est encore recommandée sur une parcelle (règle SE3)
require_once '../../session.php';
require_once '../../Controller/SemenceC.php';
exigerAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    if ((new SemenceC())->supprimerSemence((int) ($_POST['id'] ?? 0))) {
        message('Semence supprimée.');
    } else {
        message('Suppression impossible : cette semence est encore recommandée sur une parcelle.', 'erreur');
    }
}
header('Location: listeSemences.php');
exit;
