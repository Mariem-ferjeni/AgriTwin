<?php
// CREATE + UPDATE (Front Office) : ajout (?culture=X ou ?parcelle=Y pour présélectionner) ou modification (?id=Z)
require_once '../../session.php';
require_once '../../Controller/PlantationC.php';
require_once '../../Controller/ParcelleC.php';
require_once '../../Controller/CultureC.php';
exigerAgriculteur();

$plc = new PlantationC();
$id = (int) ($_GET['id'] ?? 0);
$erreurs = [];
$pla = ['date_plantation' => date('Y-m-d'), 'superficie' => '',
        'id_parcelle' => (int) ($_GET['parcelle'] ?? 0), 'id_culture' => (int) ($_GET['culture'] ?? 0)];

if ($id > 0) {
    $pla = $plc->getPlantation($id, $_SESSION['id']);     // seulement SES plantations
    if (!$pla) {
        message('Plantation introuvable.', 'erreur');
        header('Location: mesPlantations.php');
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
    // L'id de session est passé : la parcelle choisie doit appartenir à l'agriculteur
    $erreurs = $plc->validerPlantation($plantation, $id, $_SESSION['id']);

    if (empty($erreurs)) {
        if ($id > 0) {
            $plc->modifierPlantation($plantation, $id);
            message('Plantation modifiée.');
        } else {
            $plc->ajouterPlantation($plantation);
            message('Plantation ajoutée.');
        }
        header('Location: mesPlantations.php');
        exit;
    }
    $pla['date_plantation'] = $plantation->getDatePlantation();
    $pla['superficie'] = $plantation->getSuperficie();
    $pla['id_parcelle'] = $plantation->getIdParcelle();
    $pla['id_culture'] = $plantation->getIdCulture();
}

$pc = new ParcelleC();
$cc = new CultureC();
$parcelles = $pc->listeParcelles($_SESSION['id']);
if (empty($parcelles)) {
    message("Créez d'abord une parcelle avant de planter une culture.", 'erreur');
    header('Location: mesParcelles.php');
    exit;
}
$cultures = $cc->listeCultures();
$titre = $id > 0 ? 'Modifier une plantation' : 'Nouvelle plantation';
$pageActive = 'plantations';
$retour = 'mesPlantations.php';
require '../layout/front_haut.php';
?>
<div class="carte carte-form">
    <h2><?= $titre ?></h2>
    <?php require '../partials/form_plantation.php'; ?>
</div>
<?php require '../layout/bas.php'; ?>
