<?php
// DELETE (Front Office) : suppression d'un résultat d'une de SES simulations (refusée si c'est le dernier : règle R2)
require_once '../../session.php';
require_once '../../Controller/ResultatSimulationC.php';
exigerAgriculteur();

$retour = 'mesSimulations.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    $rc = new ResultatSimulationC();
    $res = $rc->getResultat((int) ($_POST['id'] ?? 0), $_SESSION['id']);     // vérification du propriétaire
    if (!$res) {
        message('Résultat introuvable.', 'erreur');
    } else {
        $retour = 'simulation.php?id=' . $res['id_simulation'];
        if ($rc->supprimerResultat($res['id_resultat'], $res['id_simulation'])) {
            message('Résultat supprimé.');
        } else {
            message('Suppression impossible : une simulation garde toujours au moins un résultat.', 'erreur');
        }
    }
}
header('Location: ' . $retour);
exit;
