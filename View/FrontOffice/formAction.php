<?php
// CREATE + UPDATE (Front Office) : ajout (?observation=X) ou modification (?id=Y) d'une action agricole
require_once '../../session.php';
require_once '../../Controller/ObservationC.php';
require_once '../../Controller/ActionAgricoleC.php';
exigerAgriculteur();

$ac = new ActionAgricoleC();
$id = (int) ($_GET['id'] ?? 0);
$erreurs = [];
$act = ['nom_action' => '', 'description' => '', 'date_action' => date('Y-m-d'), 'statut' => 'planifiée',
        'id_observation' => (int) ($_GET['observation'] ?? 0)];

if ($id > 0) {
    $act = $ac->getAction($id, $_SESSION['id']);     // seulement les actions de SES observations
    if (!$act) {
        message('Action introuvable.', 'erreur');
        header('Location: journal.php');
        exit;
    }
}

// L'observation vient du lien « Ajouter une action » (?observation=X) ou de l'action modifiée :
// elle n'est pas choisie dans le formulaire. Elle doit appartenir à l'agriculteur connecté.
$observation = (new ObservationC())->getObservation($act['id_observation'], $_SESSION['id']);
if (!$observation) {
    message('Observation introuvable.', 'erreur');
    header('Location: journal.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    $action = new ActionAgricole(
        trim($_POST['nom_action'] ?? ''),
        trim($_POST['description'] ?? ''),
        trim($_POST['date_action'] ?? ''),
        $_POST['statut'] ?? '',
        $observation['id_observation']        // imposée par le serveur, jamais lue dans le formulaire
    );
    $erreurs = $ac->validerAction($action, $_SESSION['id']);     // règle AC1 : SES observations

    if (empty($erreurs)) {
        if ($id > 0) {
            $ac->modifierAction($action, $id);
            message('Action modifiée.');
        } else {
            $ac->ajouterAction($action);
            message('Action ajoutée.');
        }
        header('Location: observation.php?id=' . $action->getIdObservation());
        exit;
    }
    $act = ['nom_action' => $action->getNomAction(), 'description' => $action->getDescription(), 'date_action' => $action->getDateAction(),
            'statut' => $action->getStatut(), 'id_observation' => $action->getIdObservation()];
}

$retour = $act['id_observation'] > 0 ? 'observation.php?id=' . $act['id_observation'] : 'journal.php';
$titre = $id > 0 ? 'Modifier une action' : 'Nouvelle action';
$pageActive = 'journal';
require '../layout/front_haut.php';
?>
<div class="carte carte-form">
    <h2><?= $titre ?></h2>
    <?php require '../partials/form_action.php'; ?>
</div>
<?php require '../layout/bas.php'; ?>
