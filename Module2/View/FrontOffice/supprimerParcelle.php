<?php
// DELETE (Front Office) : l'agriculteur supprime une de SES parcelles (ses interventions partent en cascade)
require_once '../../session.php';
require_once '../../Controller/ParcelleC.php';
exigerAgriculteur();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    $pc = new ParcelleC();
    $id = (int) ($_POST['id'] ?? 0);
    if ($pc->getParcelle($id, $_SESSION['id'])) {      // vérification du propriétaire
        $pc->supprimerParcelle($id);
        message('Parcelle supprimée avec ses interventions, plantations et simulations.');
    } else {
        message('Parcelle introuvable.', 'erreur');
    }
}
header('Location: mesParcelles.php');
exit;
