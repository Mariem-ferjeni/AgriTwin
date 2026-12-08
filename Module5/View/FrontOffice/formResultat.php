<?php
// UPDATE (Front Office) : commentaire et choix « retenu » d'un résultat d'une de SES simulations
require_once '../../session.php';
require_once '../../Controller/ResultatSimulationC.php';
exigerAgriculteur();

$rc = new ResultatSimulationC();
$id = (int) ($_GET['id'] ?? 0);
$res = $rc->getResultat($id, $_SESSION['id']);
if (!$res) {
    message('Résultat introuvable.', 'erreur');
    header('Location: mesSimulations.php');
    exit;
}
$erreurs = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    $commentaire = trim($_POST['commentaire'] ?? '');
    $retenu = isset($_POST['retenu']);
    $erreurs = $rc->validerCommentaire($commentaire);
    if (empty($erreurs)) {
        $rc->modifierResultat($id, $res['id_simulation'], $commentaire, $retenu);
        message('Résultat mis à jour.');
        header('Location: simulation.php?id=' . $res['id_simulation']);
        exit;
    }
    $res['commentaire'] = $commentaire;
    $res['retenu'] = $retenu;
}

$titre = 'Annoter un résultat';
$pageActive = 'simulations';
$retour = 'simulation.php?id=' . $res['id_simulation'];
require '../layout/front_haut.php';
?>
<div class="carte carte-form">
    <h2><?= htmlspecialchars($res['simulation_nom']) ?></h2>
    <?php require '../partials/form_resultat.php'; ?>
</div>
<?php require '../layout/bas.php'; ?>
