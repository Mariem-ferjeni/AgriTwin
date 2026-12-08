<?php
// CREATE + UPDATE (Front Office) : nouvelle simulation (?parcelle=X / ?culture=Y pour présélectionner)
// ou modification des paramètres (?id=Z). Chaque enregistrement calcule un NOUVEAU résultat (historique).
require_once '../../session.php';
require_once '../../Controller/SimulationC.php';
require_once '../../Controller/ResultatSimulationC.php';
require_once '../../Controller/ParcelleC.php';
require_once '../../Controller/CultureC.php';
exigerAgriculteur();

$smc = new SimulationC();
$id = (int) ($_GET['id'] ?? 0);
$erreurs = [];
$sim = ['nom' => '', 'id_parcelle' => (int) ($_GET['parcelle'] ?? 0), 'id_culture' => (int) ($_GET['culture'] ?? 0),
        'superficie' => '', 'pluie_mm' => '380', 'temperature' => '20', 'irrigation_mm' => '0',
        'engrais_kg_ha' => '100', 'variation_prix' => '0'];

if ($id > 0) {
    $sim = $smc->getSimulation($id, $_SESSION['id']);     // seulement SES simulations
    if (!$sim) {
        message('Simulation introuvable.', 'erreur');
        header('Location: mesSimulations.php');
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
    // L'id de session est passé : la parcelle choisie doit appartenir à l'agriculteur (règle SI1)
    $erreurs = $smc->validerSimulation($simulation, $id, $_SESSION['id']);

    if (empty($erreurs)) {
        if ($id > 0) {
            $smc->modifierSimulation($simulation, $id);
        } else {
            $id = $smc->ajouterSimulation($simulation);
        }
        // Règle R1 : le serveur calcule un nouveau résultat avec les paramètres enregistrés
        (new ResultatSimulationC())->calculerEtAjouter($smc->getSimulation($id));
        message('Calcul terminé : voici le nouveau résultat.');
        header('Location: simulation.php?id=' . $id);
        exit;
    }
    foreach (['nom' => 'getNom', 'superficie' => 'getSuperficie', 'pluie_mm' => 'getPluieMm', 'temperature' => 'getTemperature',
              'irrigation_mm' => 'getIrrigationMm', 'engrais_kg_ha' => 'getEngraisKgHa', 'variation_prix' => 'getVariationPrix',
              'id_parcelle' => 'getIdParcelle', 'id_culture' => 'getIdCulture'] as $champ => $getter) {
        $sim[$champ] = $simulation->$getter();
    }
}

$parcelles = (new ParcelleC())->listeParcelles($_SESSION['id']);
if (empty($parcelles)) {
    message("Créez d'abord une parcelle avant de lancer une simulation.", 'erreur');
    header('Location: mesParcelles.php');
    exit;
}
$cultures = (new CultureC())->listeCultures();
$titre = $id > 0 ? 'Modifier les paramètres' : 'Nouvelle simulation';
$pageActive = 'simulations';
$retour = $id > 0 ? 'simulation.php?id=' . $id : 'mesSimulations.php';
require '../layout/front_haut.php';
?>
<div class="carte carte-form carte-form-large">
    <h2><?= $titre ?></h2>
    <p class="muted">Choisissez une parcelle, une culture et les conditions de la saison : AgriTwin calcule le rendement,
        l'eau consommée, les coûts et la marge. <?= $id > 0 ? 'Un nouveau résultat sera ajouté à l\'historique.' : '' ?></p>
    <?php require '../partials/form_simulation.php'; ?>
</div>
<?php require '../layout/bas.php'; ?>
