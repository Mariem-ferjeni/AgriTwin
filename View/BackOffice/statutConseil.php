<?php
// UPDATE (Back Office) : publier ou refuser un conseil en un clic (règles CO3 et CO5)
require_once '../../session.php';
require_once '../../Controller/ConseilAgricoleC.php';
exigerAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    $statut = $_POST['statut'] ?? '';
    if (in_array($statut, ConseilAgricoleC::STATUTS, true)) {
        (new ConseilAgricoleC())->changerStatut((int) ($_POST['id'] ?? 0), $statut);
        message($statut === 'publié' ? 'Conseil publié : il est visible par tous les agriculteurs.' : 'Conseil ' . $statut . '.');
    }
}
header('Location: listeConseils.php');
exit;
