<?php
// CREATE + UPDATE (Front Office) : ajout (?parcelle=X) ou modification (?id=Y) d'une intervention
require_once '../../session.php';
require_once '../../Controller/ParcelleC.php';
require_once '../../Controller/InterventionC.php';
exigerAgriculteur();

$pc = new ParcelleC();
$ic = new InterventionC();
$id = (int) ($_GET['id'] ?? 0);
$erreurs = [];
$inter = ['type_intervention' => '', 'date_intervention' => date('Y-m-d'), 'statut' => 'réalisée',
          'cout' => '', 'description' => '', 'id_parcelle' => (int) ($_GET['parcelle'] ?? 0)];

if ($id > 0) {
    $inter = $ic->getIntervention($id, $_SESSION['id']);     // seulement les interventions de SES parcelles
    if (!$inter) {
        message('Intervention introuvable.', 'erreur');
        header('Location: mesParcelles.php');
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
    // L'id de session est passé : la parcelle choisie doit appartenir à l'agriculteur (règle I1)
    $erreurs = $ic->validerIntervention($intervention, $id, $_SESSION['id']);

    if (empty($erreurs)) {
        if ($id > 0) {
            $ic->modifierIntervention($intervention, $id);
            message('Intervention modifiée.');
        } else {
            $ic->ajouterIntervention($intervention);
            message('Intervention ajoutée.');
        }
        header('Location: parcelle.php?id=' . $intervention->getIdParcelle());
        exit;
    }
    $inter['type_intervention'] = $intervention->getTypeIntervention();
    $inter['date_intervention'] = $intervention->getDateIntervention();
    $inter['statut'] = $intervention->getStatut();
    $inter['cout'] = $intervention->getCout();
    $inter['description'] = $intervention->getDescription();
    $inter['id_parcelle'] = $intervention->getIdParcelle();
}

$parcelles = $pc->listeParcelles($_SESSION['id']);
$titre = $id > 0 ? 'Modifier une intervention' : 'Nouvelle intervention';
$pageActive = 'parcelles';
$retour = $inter['id_parcelle'] > 0 ? 'parcelle.php?id=' . $inter['id_parcelle'] : 'mesParcelles.php';
require '../layout/front_haut.php';
?>
<div class="carte carte-form">
    <h2><?= $titre ?></h2>
    <?php require '../partials/form_intervention.php'; ?>
</div>
<?php require '../layout/bas.php'; ?>
