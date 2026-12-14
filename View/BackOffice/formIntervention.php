<?php
// CREATE + UPDATE (Back Office) : intervention sur n'importe quelle parcelle
require_once '../../session.php';
require_once '../../Controller/ParcelleC.php';
require_once '../../Controller/InterventionC.php';
exigerAdmin();

$pc = new ParcelleC();
$ic = new InterventionC();
$id = (int) ($_GET['id'] ?? 0);
$erreurs = [];
$inter = ['type_intervention' => '', 'date_intervention' => date('Y-m-d'), 'statut' => 'réalisée',
          'cout' => '', 'description' => '', 'id_parcelle' => (int) ($_GET['parcelle'] ?? 0)];

if ($id > 0) {
    $inter = $ic->getIntervention($id);
    if (!$inter) {
        message('Intervention introuvable.', 'erreur');
        header('Location: listeInterventions.php');
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    $intervention = new Intervention(
        trim($_POST['type_intervention'] ?? ''),
        trim($_POST['date_intervention'] ?? ''),
        trim($_POST['statut'] ?? ''),
        str_replace(',', '.', trim($_POST['cout'] ?? '')),
        trim($_POST['description'] ?? ''),
        (int) ($_POST['id_parcelle'] ?? 0)
    );
    $erreurs = $ic->validerIntervention($intervention, $id);

    if (empty($erreurs)) {
        if ($id > 0) {
            $ic->modifierIntervention($intervention, $id);
            message('Intervention modifiée.');
        } else {
            $ic->ajouterIntervention($intervention);
            message('Intervention ajoutée.');
        }
        header('Location: listeInterventions.php');
        exit;
    }
    $inter['type_intervention'] = $intervention->getTypeIntervention();
    $inter['date_intervention'] = $intervention->getDateIntervention();
    $inter['statut'] = $intervention->getStatut();
    $inter['cout'] = $intervention->getCout();
    $inter['description'] = $intervention->getDescription();
    $inter['id_parcelle'] = $intervention->getIdParcelle();
}

$parcelles = $pc->listeParcelles();
$titre = $id > 0 ? 'Modifier une intervention' : 'Ajouter une intervention';
$pageActive = 'interventions';
$retour = 'listeInterventions.php';
require '../layout/back_haut.php';
?>
<div class="carte carte-form">
    <h2><?= $id > 0 ? 'Intervention n°' . $id : 'Nouvelle intervention' ?></h2>
    <?php require '../partials/form_intervention.php'; ?>
</div>
<?php require '../layout/bas.php'; ?>
