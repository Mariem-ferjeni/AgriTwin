<?php
// CREATE (Front Office) : enregistre une semence conseillée pour une de SES parcelles (statut « proposée »)
require_once '../../session.php';
require_once '../../Controller/RecommandationSemenceC.php';
exigerAgriculteur();

$idParcelle = (int) ($_POST['id_parcelle'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    $rc = new RecommandationSemenceC();
    $reco = new RecommandationSemence($idParcelle, (int) ($_POST['id_semence'] ?? 0), 'proposée', '');
    $erreurs = $rc->validerRecommandation($reco, 0, $_SESSION['id']);     // règles RS1 et RS2
    if (empty($erreurs)) {
        $rc->ajouterRecommandation($reco);
        message('Recommandation enregistrée.');
    } else {
        message(implode(' ', $erreurs), 'erreur');
    }
}
header('Location: recommandations.php?parcelle=' . $idParcelle);
exit;
