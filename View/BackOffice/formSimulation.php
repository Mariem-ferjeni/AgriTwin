<?php
// CREATE + UPDATE (Back Office) : simulation sur n'importe quelle parcelle.
// Chaque enregistrement calcule un nouveau résultat (règle R1).

// Charge la session et les fonctions de sécurité.
require_once '../../session.php';

// Charge les contrôleurs nécessaires à la gestion des simulations, résultats,
// parcelles et cultures.
require_once '../../Controller/SimulationC.php';
require_once '../../Controller/ResultatSimulationC.php';
require_once '../../Controller/ParcelleC.php';
require_once '../../Controller/CultureC.php';

// Vérifie que seul un administrateur peut accéder à cette page.
exigerAdmin();

// Crée un objet du contrôleur des simulations.
$smc = new SimulationC();

// Récupère l'identifiant de la simulation depuis l'URL.
// Si aucun identifiant n'est fourni, la valeur sera 0.
$id = (int) ($_GET['id'] ?? 0);

// Initialise le tableau des erreurs.
$erreurs = [];

// Initialise les valeurs du formulaire.
// Ces valeurs sont utilisées lors de l'ajout d'une nouvelle simulation.
// Elles servent aussi de valeurs par défaut.
$sim = ['nom' => '', 'id_parcelle' => 0, 'id_culture' => 0, 'superficie' => '', 'pluie_mm' => '380',
        'temperature' => '20', 'irrigation_mm' => '0', 'engrais_kg_ha' => '100', 'variation_prix' => '0'];

// Si un identifiant existe, on est dans le cas de la modification.
if ($id > 0) {

    // Récupère les informations de la simulation à modifier.
    $sim = $smc->getSimulation($id);

    // Vérifie si la simulation existe dans la base de données.
    if (!$sim) {

        // Affiche un message d'erreur si la simulation est introuvable.
        message('Simulation introuvable.', 'erreur');

        // Redirige vers la liste des simulations.
        header('Location: listeSimulations.php');
        exit;
    }
}

// Vérifie si le formulaire a été envoyé avec la méthode POST.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Vérifie le jeton CSRF pour protéger le formulaire contre les requêtes frauduleuses.
    verifierCsrf();

    // Récupère les données saisies dans le formulaire et crée un objet Simulation.
    $simulation = new Simulation(

        // Récupère le nom et supprime les espaces inutiles au début et à la fin.
        trim($_POST['nom'] ?? ''),

        // Récupère la superficie et remplace la virgule décimale par un point.
        str_replace(',', '.', trim($_POST['superficie'] ?? '')),

        // Récupère la quantité de pluie en millimètres.
        trim($_POST['pluie_mm'] ?? ''),

        // Récupère la température et remplace la virgule décimale par un point.
        str_replace(',', '.', trim($_POST['temperature'] ?? '')),

        // Récupère la quantité d'irrigation en millimètres.
        trim($_POST['irrigation_mm'] ?? ''),

        // Récupère la quantité d'engrais en kg par hectare.
        trim($_POST['engrais_kg_ha'] ?? ''),

        // Récupère la variation du prix en pourcentage.
        trim($_POST['variation_prix'] ?? ''),

        // Récupère l'identifiant de la parcelle sélectionnée.
        (int) ($_POST['id_parcelle'] ?? 0),

        // Récupère l'identifiant de la culture sélectionnée.
        (int) ($_POST['id_culture'] ?? 0)
    );

    // Vérifie les données de la simulation selon les règles définies dans le contrôleur.
    $erreurs = $smc->validerSimulation($simulation, $id);

    // Si aucune erreur n'est détectée, on peut enregistrer la simulation.
    if (empty($erreurs)) {

        // Cas 1 : un identifiant existe, donc on modifie une simulation existante.
        if ($id > 0) {
            $smc->modifierSimulation($simulation, $id);

            // Informe l'administrateur que la simulation a été modifiée.
            message('Simulation modifiée : un nouveau résultat a été calculé.');

        // Cas 2 : aucun identifiant, donc on ajoute une nouvelle simulation.
        } else {
            $id = $smc->ajouterSimulation($simulation);

            // Informe l'administrateur que la simulation a été ajoutée.
            message('Simulation ajoutée et calculée.');
        }

        // Calcule et ajoute un nouveau résultat à partir de la simulation enregistrée.
        // On récupère d'abord la simulation enregistrée grâce à son identifiant.
        (new ResultatSimulationC())->calculerEtAjouter($smc->getSimulation($id));

        // Redirige vers la liste des simulations après l'enregistrement.
        header('Location: listeSimulations.php');
        exit;
    }

    // Si des erreurs existent, on conserve les valeurs saisies dans le formulaire.
    // Chaque clé du tableau correspond à un champ du formulaire.
    // Chaque valeur indique la méthode getter à utiliser pour récupérer la donnée.
    foreach (['nom' => 'getNom', 'superficie' => 'getSuperficie', 'pluie_mm' => 'getPluieMm', 'temperature' => 'getTemperature',
              'irrigation_mm' => 'getIrrigationMm', 'engrais_kg_ha' => 'getEngraisKgHa', 'variation_prix' => 'getVariationPrix',
              'id_parcelle' => 'getIdParcelle', 'id_culture' => 'getIdCulture'] as $champ => $getter) {

        // Appelle le getter correspondant et remet la valeur dans le tableau $sim.
        // Cela permet de réafficher les données saisies après une erreur.
        $sim[$champ] = $simulation->$getter();
    }
}

// Récupère la liste des parcelles pour permettre à l'administrateur d'en choisir une.
$parcelles = (new ParcelleC())->listeParcelles();

// Récupère la liste des cultures pour permettre à l'administrateur d'en choisir une.
$cultures = (new CultureC())->listeCultures();

// Définit le titre selon qu'il s'agit d'un ajout ou d'une modification.
$titre = $id > 0 ? 'Modifier une simulation' : 'Ajouter une simulation';

// Indique que la rubrique active du menu est celle des simulations.
$pageActive = 'simulations';

// Définit la page de retour vers la liste des simulations.
$retour = 'listeSimulations.php';

// Charge la partie supérieure du layout Back Office.
require '../layout/back_haut.php';
?>

<!-- Conteneur du formulaire de simulation dans le Back Office -->
<div class="carte carte-form carte-form-large">

    <!-- Affiche le numéro de la simulation ou le titre de création. -->
    <h2><?= $id > 0 ? 'Simulation n°' . $id : 'Nouvelle simulation' ?></h2>

    <!-- Intègre le formulaire partagé pour saisir ou modifier les paramètres. -->
    <?php require '../partials/form_simulation.php'; ?>
</div>

<!-- Charge la partie inférieure du layout. -->
<?php require '../layout/bas.php'; ?>