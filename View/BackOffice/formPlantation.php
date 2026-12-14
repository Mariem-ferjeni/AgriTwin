<?php
// CREATE + UPDATE (Back Office) : plantation sur n'importe quelle parcelle
require_once '../../session.php';
require_once '../../Controller/PlantationC.php';
require_once '../../Controller/ParcelleC.php';
require_once '../../Controller/CultureC.php';
exigerAdmin();

$plc = new PlantationC();
$id = (int) ($_GET['id'] ?? 0);
$erreurs = [];
$pla = ['date_plantation' => date('Y-m-d'), 'superficie' => '', 'id_parcelle' => 0, 'id_culture' => 0];

if ($id > 0) {
    $pla = $plc->getPlantation($id);
    if (!$pla) {
        message('Plantation introuvable.', 'erreur');
        header('Location: listePlantations.php');
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    $plantation = new Plantation(
        trim($_POST['date_plantation'] ?? ''),
        str_replace(',', '.', trim($_POST['superficie'] ?? '')),
        (int) ($_POST['id_parcelle'] ?? 0),
        (int) ($_POST['id_culture'] ?? 0)
    );
    $erreurs = $plc->validerPlantation($plantation, $id);

    if (empty($erreurs)) {
        if ($id > 0) {
            $plc->modifierPlantation($plantation, $id);
            message('Plantation modifiée.');
        } else {
            $plc->ajouterPlantation($plantation);
            message('Plantation ajoutée.');
        }
        header('Location: listePlantations.php');
        exit;
    }
    $pla['date_plantation'] = $plantation->getDatePlantation();
    $pla['superficie'] = $plantation->getSuperficie();
    $pla['id_parcelle'] = $plantation->getIdParcelle();
    $pla['id_culture'] = $plantation->getIdCulture();
}

$pc = new ParcelleC();
$cc = new CultureC();
$parcelles = $pc->listeParcelles();
$cultures = $cc->listeCultures();
$titre = $id > 0 ? 'Modifier une plantation' : 'Ajouter une plantation';
$pageActive = 'plantations';
$retour = 'listePlantations.php';
require '../layout/back_haut.php';
?>
<div class="carte carte-form">
    <h2><?= $id > 0 ? 'Plantation n°' . $id : 'Nouvelle plantation' ?></h2>
    <?php require '../partials/form_plantation.php'; ?>
</div>
<?php require '../layout/bas.php'; ?>
