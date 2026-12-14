<?php
// CREATE + UPDATE (Front Office) : sans ?id = ajout, avec ?id = modification
require_once '../../session.php';
require_once '../../Controller/ParcelleC.php';
exigerAgriculteur();

$pc = new ParcelleC();
$id = (int) ($_GET['id'] ?? 0);
$erreurs = [];
// ?exploitation=X permet de présélectionner l'exploitation (lien depuis "Mes exploitations")
$par = ['nom' => '', 'superficie' => '', 'localisation' => '', 'type_sol' => '', 'latitude' => '', 'longitude' => '', 'id_exploitation' => (int) ($_GET['exploitation'] ?? 0)];

if ($id > 0) {
    // Règle 1 : on ne peut modifier que SES parcelles
    $par = $pc->getParcelle($id, $_SESSION['id']);
    if (!$par) {
        message('Parcelle introuvable.', 'erreur');
        header('Location: mesParcelles.php');
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    // Position GPS facultative (remplie en cliquant sur la carte) : champ vide = null
    $lat = str_replace(',', '.', trim($_POST['latitude'] ?? ''));
    $lng = str_replace(',', '.', trim($_POST['longitude'] ?? ''));
    $parcelle = new Parcelle(
        trim($_POST['nom'] ?? ''),
        str_replace(',', '.', trim($_POST['superficie'] ?? '')),
        trim($_POST['localisation'] ?? ''),
        $_POST['type_sol'] ?? '',
        (int) ($_POST['id_exploitation'] ?? 0),
        $lat === '' ? null : $lat,
        $lng === '' ? null : $lng
    );
    // L'id de session est passé : l'exploitation choisie doit appartenir à l'agriculteur
    $erreurs = $pc->validerParcelle($parcelle, $id, $_SESSION['id']);

    if (empty($erreurs)) {
        if ($id > 0) {
            $pc->modifierParcelle($parcelle, $id);
            message('Parcelle modifiée.');
        } else {
            $pc->ajouterParcelle($parcelle);
            message('Parcelle ajoutée.');
        }
        header('Location: mesParcelles.php');
        exit;
    }
    $par['nom'] = $parcelle->getNom();
    $par['superficie'] = $parcelle->getSuperficie();
    $par['localisation'] = $parcelle->getLocalisation();
    $par['type_sol'] = $parcelle->getTypeSol();
    $par['id_exploitation'] = $parcelle->getIdExploitation();
    $par['latitude'] = $parcelle->getLatitude();
    $par['longitude'] = $parcelle->getLongitude();
}

$exploitations = $pc->occupationExploitations($_SESSION['id']);
if (empty($exploitations)) {
    message("Créez d'abord une exploitation avant d'ajouter des parcelles.", 'erreur');
    header('Location: formExploitation.php');
    exit;
}

$titre = $id > 0 ? 'Modifier une parcelle' : 'Nouvelle parcelle';
$pageActive = 'parcelles';
$retour = 'mesParcelles.php';
require '../layout/front_haut.php';
?>
<div class="carte carte-form">
    <h2><?= $titre ?></h2>
    <?php require '../partials/form_parcelle.php'; ?>
</div>
<?php require '../layout/bas.php'; ?>
