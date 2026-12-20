<?php
// CREATE + UPDATE (Back Office) : action agricole liée à n'importe quelle observation
require_once '../../session.php';
require_once '../../Controller/ObservationC.php';
require_once '../../Controller/ActionAgricoleC.php';
exigerAdmin();

$ac = new ActionAgricoleC();
$id = (int) ($_GET['id'] ?? 0);
$erreurs = [];
$act = ['nom_action' => '', 'description' => '', 'date_action' => date('Y-m-d'), 'statut' => 'planifiée',
        'id_observation' => (int) ($_GET['observation'] ?? 0)];

if ($id > 0) {
    $act = $ac->getAction($id);
    if (!$act) {
        message('Action introuvable.', 'erreur');
        header('Location: listeActions.php');
        exit;
    }
}

// Observation imposée quand on vient d'une observation (?observation=X) ou qu'on modifie une action
$observation = null;
if ($act['id_observation'] > 0) {
    $observation = (new ObservationC())->getObservation($act['id_observation']);
    if (!$observation) {
        message('Observation introuvable.', 'erreur');
        header('Location: listeActions.php');
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    $action = new ActionAgricole(
        trim($_POST['nom_action'] ?? ''),
        trim($_POST['description'] ?? ''),
        trim($_POST['date_action'] ?? ''),
        $_POST['statut'] ?? '',
        $observation ? $observation['id_observation'] : (int) ($_POST['id_observation'] ?? 0)
    );
    $erreurs = $ac->validerAction($action);

    if (empty($erreurs)) {
        if ($id > 0) {
            $ac->modifierAction($action, $id);
            message('Action modifiée.');
        } else {
            $ac->ajouterAction($action);
            message('Action ajoutée.');
        }
        header('Location: listeActions.php');
        exit;
    }
    $act = ['nom_action' => $action->getNomAction(), 'description' => $action->getDescription(), 'date_action' => $action->getDateAction(),
            'statut' => $action->getStatut(), 'id_observation' => $action->getIdObservation()];
}

$observations = $observation ? [] : (new ObservationC())->listeObservations();
$retour = 'listeActions.php';
$titre = $id > 0 ? 'Modifier une action' : 'Ajouter une action';
$pageActive = 'actions';
require '../layout/back_haut.php';
?>
<div class="carte carte-form">
    <h2><?= $id > 0 ? 'Action n°' . $id : 'Nouvelle action' ?></h2>
    <?php require '../partials/form_action.php'; ?>
</div>
<?php require '../layout/bas.php'; ?>
