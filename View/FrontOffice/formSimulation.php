<?php
// CREATE + UPDATE (Front Office) : nouvelle simulation (?parcelle=X / ?culture=Y pour présélectionner)
// ou modification des paramètres (?id=Z). Chaque enregistrement calcule un NOUVEAU résultat (historique).

// On charge la session et les contrôleurs nécessaires.
require_once '../../session.php';
require_once '../../Controller/SimulationC.php';
require_once '../../Controller/ResultatSimulationC.php';
require_once '../../Controller/ParcelleC.php';
require_once '../../Controller/CultureC.php';

// Cette page est réservée aux agriculteurs connectés.
exigerAgriculteur();

// Création du contrôleur des simulations.
$smc = new SimulationC();

// Récupération de l'identifiant de la simulation dans l'URL.
// Si aucun ID n'est fourni, on considère qu'il s'agit d'une nouvelle simulation.
$id = (int) ($_GET['id'] ?? 0);

// Tableau qui contiendra les éventuelles erreurs de validation.
$erreurs = [];

// Valeurs initiales du formulaire.
// Certaines valeurs peuvent être présélectionnées depuis l'URL.
// Les autres valeurs sont des valeurs par défaut proposées à l'agriculteur.
$sim = ['nom' => '', 'id_parcelle' => (int) ($_GET['parcelle'] ?? 0), 'id_culture' => (int) ($_GET['culture'] ?? 0),
        'superficie' => '', 'pluie_mm' => '380', 'temperature' => '20', 'irrigation_mm' => '0',
        'engrais_kg_ha' => '100', 'variation_prix' => '0'];

// Si un ID existe, on est dans le cas de la modification d'une simulation.
if ($id > 0) {
    // On récupère la simulation en vérifiant qu'elle appartient à l'agriculteur connecté.
    $sim = $smc->getSimulation($id, $_SESSION['id']);     // seulement SES simulations
    if (!$sim) {
        // Si la simulation n'existe pas ou n'appartient pas à cet agriculteur,
        // on affiche une erreur et on retourne à la liste de ses simulations.
        message('Simulation introuvable.', 'erreur');
        header('Location: mesSimulations.php');
        exit;
    }
}

// Traitement du formulaire lorsqu'il est envoyé.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Vérification du jeton CSRF pour protéger le formulaire contre les envois frauduleux.
    verifierCsrf();

    // Création d'un objet Simulation à partir des données envoyées par le formulaire.
    // trim() supprime les espaces inutiles.
    // str_replace() remplace la virgule par un point pour les nombres décimaux.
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
    // Le contrôleur vérifie les données saisies et les droits de l'agriculteur.
    $erreurs = $smc->validerSimulation($simulation, $id, $_SESSION['id']);

    // On continue uniquement si aucune erreur de validation n'a été trouvée.
    if (empty($erreurs)) {
        if ($id > 0) {
            // Cas UPDATE : modification des paramètres d'une simulation existante.
            $smc->modifierSimulation($simulation, $id);
        } else {
            // Cas CREATE : ajout d'une nouvelle simulation dans la base de données.
            // La méthode retourne l'ID de la simulation créée.
            $id = $smc->ajouterSimulation($simulation);
        }

        // Règle R1 : le serveur calcule un nouveau résultat avec les paramètres enregistrés
        // On récupère la simulation enregistrée, puis on calcule et ajoute un nouveau résultat.
        // Cela conserve les anciens résultats dans l'historique.
        (new ResultatSimulationC())->calculerEtAjouter($smc->getSimulation($id));

        // Message de confirmation puis redirection vers la page de détail de la simulation.
        message('Calcul terminé : voici le nouveau résultat.');
        header('Location: simulation.php?id=' . $id);
        exit;
    }

    // En cas d'erreurs, on récupère les valeurs saisies pour les réafficher dans le formulaire.
    // Chaque getter permet de récupérer la valeur correspondante depuis l'objet Simulation.
    foreach (['nom' => 'getNom', 'superficie' => 'getSuperficie', 'pluie_mm' => 'getPluieMm', 'temperature' => 'getTemperature',
              'irrigation_mm' => 'getIrrigationMm', 'engrais_kg_ha' => 'getEngraisKgHa', 'variation_prix' => 'getVariationPrix',
              'id_parcelle' => 'getIdParcelle', 'id_culture' => 'getIdCulture'] as $champ => $getter) {
        $sim[$champ] = $simulation->$getter();
    }
}

// Récupération des parcelles appartenant à l'agriculteur connecté.
// Elles seront proposées dans le formulaire.
$parcelles = (new ParcelleC())->listeParcelles($_SESSION['id']);

// Une simulation nécessite une parcelle : si l'agriculteur n'en possède aucune,
// on affiche un message et on le redirige vers la gestion de ses parcelles.
if (empty($parcelles)) {
    message("Créez d'abord une parcelle avant de lancer une simulation.", 'erreur');
    header('Location: mesParcelles.php');
    exit;
}

// Récupération de la liste des cultures disponibles.
$cultures = (new CultureC())->listeCultures();

// Préparation des informations utilisées par le layout de la page.
$titre = $id > 0 ? 'Modifier les paramètres' : 'Nouvelle simulation';
$pageActive = 'simulations';
$retour = $id > 0 ? 'simulation.php?id=' . $id : 'mesSimulations.php';

// Inclusion de l'en-tête commun du Front Office.
require '../layout/front_haut.php';
?>

<!-- Affichage du formulaire dans une carte -->
<div class="carte carte-form carte-form-large">
    <h2><?= $titre ?></h2>
    <p class="muted">Choisissez une parcelle, une culture et les conditions de la saison : AgriTwin calcule le rendement,
        l'eau consommée, les coûts et la marge. <?= $id > 0 ? 'Un nouveau résultat sera ajouté à l\'historique.' : '' ?></p>

    <!-- Inclusion du formulaire partagé qui contient les champs de saisie -->
    <?php require '../partials/form_simulation.php'; ?>
</div>

<?php
// Inclusion du pied de page commun.
require '../layout/bas.php';
?>