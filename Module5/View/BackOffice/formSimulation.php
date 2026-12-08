<?php
// CREATE + UPDATE (Back Office) : simulation sur n'importe quelle parcelle.
// Chaque enregistrement calcule un nouveau résultat (règle R1).
require_once '../../session.php';
require_once '../../Controller/SimulationC.php';
require_once '../../Controller/ResultatSimulationC.php';
require_once '../../Controller/ParcelleC.php';
require_once '../../Controller/CultureC.php';
exigerAdmin();

$smc = new SimulationC();
$id = (int) ($_GET['id'] ?? 0);
$erreurs = [];
$sim = ['nom' => '', 'id_parcelle' => 0, 'id_culture' => 0, 'superficie' => '', 'pluie_mm' => '380',
        'temperature' => '20', 'irrigation_mm' => '0', 'engrais_kg_ha' => '100', 'variation_prix' => '0'];

if ($id > 0) {
    $sim = $smc->getSimulation($id);
    if (!$sim) {
        message('Simulation introuvable.', 'erreur');
        header('Location: listeSimulations.php');
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    $simulation = new Simulation(
        trim($_POST['nom'] ?? ''),
        str_replace(',', '.', trim($_POST['superficie'] ?? '')),
        trim($_POST['pluie_mm'] ?? ''),
        str_replace(',', '.', trim($_POST['temperature'] ?? '')),
        trim($_POST['irrigation_mm'] ?? ''),
        trim($_POST['engrais_kg_ha'] ?? ''),
        trim($_POST['variation_prix'] ?? ''),
        (int) ($_POST['id_parcelle'] ?? 0),
        (int) ($_POST['id_culture'] ?? 0)
    );
    $erreurs = $smc->validerSimulation($simulation, $id);

    if (empty($erreurs)) {
        if ($id > 0) {
            $smc->modifierSimulation($simulation, $id);
            message('Simulation modifiée : un nouveau résultat a été calculé.');
        } else {
            $id = $smc->ajouterSimulation($simulation);
            message('Simulation ajoutée et calculée.');
        }
        (new ResultatSimulationC())->calculerEtAjouter($smc->getSimulation($id));
        header('Location: listeSimulations.php');
        exit;
    }
    foreach (['nom' => 'getNom', 'superficie' => 'getSuperficie', 'pluie_mm' => 'getPluieMm', 'temperature' => 'getTemperature',
              'irrigation_mm' => 'getIrrigationMm', 'engrais_kg_ha' => 'getEngraisKgHa', 'variation_prix' => 'getVariationPrix',
              'id_parcelle' => 'getIdParcelle', 'id_culture' => 'getIdCulture'] as $champ => $getter) {
        $sim[$champ] = $simulation->$getter();
    }
}

$parcelles = (new ParcelleC())->listeParcelles();
$cultures = (new CultureC())->listeCultures();
$titre = $id > 0 ? 'Modifier une simulation' : 'Ajouter une simulation';
$pageActive = 'simulations';
$retour = 'listeSimulations.php';
require '../layout/back_haut.php';
?>
<div class="carte carte-form carte-form-large">
    <h2><?= $id > 0 ? 'Simulation n°' . $id : 'Nouvelle simulation' ?></h2>
    <?php require '../partials/form_simulation.php'; ?>
</div>
<?php require '../layout/bas.php'; ?>
