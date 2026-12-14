<?php
// CREATE + UPDATE (Back Office) : l'admin peut créer une parcelle dans n'importe quelle exploitation
require_once '../../session.php';
require_once '../../Controller/ParcelleC.php';
exigerAdmin();

$pc = new ParcelleC();
$id = (int) ($_GET['id'] ?? 0);
$erreurs = [];
$par = ['nom' => '', 'superficie' => '', 'localisation' => '', 'type_sol' => '', 'latitude' => '', 'longitude' => '', 'id_exploitation' => ''];

if ($id > 0) {
    $par = $pc->getParcelle($id);
    if (!$par) {
        message('Parcelle introuvable.', 'erreur');
        header('Location: listeParcelles.php');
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
    $erreurs = $pc->validerParcelle($parcelle, $id);    // pas d'id utilisateur : l'admin voit tout

    if (empty($erreurs)) {
        if ($id > 0) {
            $pc->modifierParcelle($parcelle, $id);
            message('Parcelle modifiée.');
        } else {
            $pc->ajouterParcelle($parcelle);
            message('Parcelle ajoutée.');
        }
        header('Location: listeParcelles.php');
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

$exploitations = $pc->occupationExploitations();
$titre = $id > 0 ? 'Modifier une parcelle' : 'Ajouter une parcelle';
$pageActive = 'parcelles';
$retour = 'listeParcelles.php';
require '../layout/back_haut.php';
?>
<div class="carte carte-form">
    <h2><?= $id > 0 ? 'Parcelle n°' . $id : 'Nouvelle parcelle' ?></h2>
    <?php require '../partials/form_parcelle.php'; ?>
</div>
<?php require '../layout/bas.php'; ?>
