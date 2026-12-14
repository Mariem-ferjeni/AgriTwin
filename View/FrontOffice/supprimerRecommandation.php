<?php
// DELETE (Front Office) : suppression d'une recommandation d'une de SES parcelles
require_once '../../session.php';
require_once '../../Controller/RecommandationSemenceC.php';
exigerAgriculteur();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    $rc = new RecommandationSemenceC();
    $id = (int) ($_POST['id'] ?? 0);
    if ($rc->getRecommandation($id, $_SESSION['id'])) {     // vérification du propriétaire
        $rc->supprimerRecommandation($id);
        message('Recommandation supprimée.');
    } else {
        message('Recommandation introuvable.', 'erreur');
    }
}
header('Location: recommandations.php');
exit;
