<?php
// DELETE (Back Office) : suppression d'un résultat (refusée si c'est le dernier de sa simulation : règle R2)
require_once '../../session.php';
require_once '../../Controller/ResultatSimulationC.php';
exigerAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    $rc = new ResultatSimulationC();
    $res = $rc->getResultat((int) ($_POST['id'] ?? 0));
    if (!$res) {
        message('Résultat introuvable.', 'erreur');
    } elseif ($rc->supprimerResultat($res['id_resultat'], $res['id_simulation'])) {
        message('Résultat supprimé.');
    } else {
        message('Suppression impossible : une simulation garde toujours au moins un résultat.', 'erreur');
    }
}
header('Location: listeResultats.php');
exit;
