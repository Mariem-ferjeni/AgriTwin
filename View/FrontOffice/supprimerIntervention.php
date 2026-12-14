<?php
// DELETE (Front Office) : suppression d'une intervention d'une de SES parcelles
require_once '../../session.php';
require_once '../../Controller/InterventionC.php';
exigerAgriculteur();

$retour = 'mesParcelles.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    $ic = new InterventionC();
    $inter = $ic->getIntervention((int) ($_POST['id'] ?? 0), $_SESSION['id']);     // vérification du propriétaire
    if ($inter) {
        $ic->supprimerIntervention($inter['id_intervention']);
        message('Intervention supprimée.');
        $retour = 'parcelle.php?id=' . $inter['id_parcelle'];
    } else {
        message('Intervention introuvable.', 'erreur');
    }
}
header('Location: ' . $retour);
exit;
