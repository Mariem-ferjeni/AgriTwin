<?php
// UPDATE (Back Office) : commentaire et choix « retenu » d'un résultat
require_once '../../session.php';
require_once '../../Controller/ResultatSimulationC.php';
exigerAdmin();

$rc = new ResultatSimulationC();
$id = (int) ($_GET['id'] ?? 0);
$res = $rc->getResultat($id);
if (!$res) {
    message('Résultat introuvable.', 'erreur');
    header('Location: listeResultats.php');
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
        header('Location: listeResultats.php');
        exit;
    }
    $res['commentaire'] = $commentaire;
    $res['retenu'] = $retenu;
}

$titre = 'Résultat n°' . $id;
$pageActive = 'resultats';
$retour = 'listeResultats.php';
require '../layout/back_haut.php';
?>
<div class="carte carte-form">
    <h2><?= htmlspecialchars($res['simulation_nom']) ?> <small class="muted">— <?= htmlspecialchars($res['proprietaire_prenom'] . ' ' . $res['proprietaire_nom']) ?></small></h2>
    <?php require '../partials/form_resultat.php'; ?>
</div>
<?php require '../layout/bas.php'; ?>
