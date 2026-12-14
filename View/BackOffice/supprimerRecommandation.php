<?php
// DELETE (Back Office) : suppression d'une recommandation
require_once '../../session.php';
require_once '../../Controller/RecommandationSemenceC.php';
exigerAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    (new RecommandationSemenceC())->supprimerRecommandation((int) ($_POST['id'] ?? 0));
    message('Recommandation supprimée.');
}
header('Location: listeRecommandations.php');
exit;
