<?php
// DELETE (Front Office) : suppression d'un de SES conseils (règle CO4)
require_once '../../session.php';
require_once '../../Controller/ConseilAgricoleC.php';
exigerAgriculteur();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    $cc = new ConseilAgricoleC();
    $c = $cc->getConseil((int) ($_POST['id'] ?? 0));
    if ($c && $c['id_utilisateur'] == $_SESSION['id']) {
        $cc->supprimerConseil($c['id_conseil']);
        message('Conseil supprimé.');
    } else {
        message('Conseil introuvable.', 'erreur');
    }
}
header('Location: mesConseils.php');
exit;
