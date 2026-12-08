<?php
// CREATE + UPDATE (Back Office) : observation sur n'importe quelle parcelle
require_once '../../session.php';
require_once '../../Controller/ParcelleC.php';
require_once '../../Controller/ObservationC.php';
exigerAdmin();

$oc = new ObservationC();
$id = (int) ($_GET['id'] ?? 0);
$erreurs = [];
$obs = ['titre' => '', 'type_observation' => '', 'gravite' => '', 'description' => '', 'date_observation' => date('Y-m-d'),
        'photo' => null, 'id_parcelle' => 0];

if ($id > 0) {
    $obs = $oc->getObservation($id);
    if (!$obs) {
        message('Observation introuvable.', 'erreur');
        header('Location: listeObservations.php');
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    $observation = new Observation(
        trim($_POST['titre'] ?? ''),
        $_POST['type_observation'] ?? '',
        $_POST['gravite'] ?? '',
        trim($_POST['description'] ?? ''),
        trim($_POST['date_observation'] ?? ''),
        (int) ($_POST['id_parcelle'] ?? 0),
        $obs['photo']
    );
    $erreurs = $oc->validerObservation($observation, $id);

    if (empty($erreurs)) {
        [$photo, $erreurPhoto] = ObservationC::traiterPhoto($_FILES['photo'] ?? null, $obs['photo'], !empty($_POST['retirer_photo']));
        if ($erreurPhoto) {
            $erreurs['photo'] = $erreurPhoto;
        } else {
            $observation->setPhoto($photo);
            if ($id > 0) {
                $oc->modifierObservation($observation, $id);
                message('Observation modifiée.');
            } else {
                $oc->ajouterObservation($observation);
                message('Observation ajoutée.');
            }
            header('Location: listeObservations.php');
            exit;
        }
    }
    $obs = ['titre' => $observation->getTitre(), 'type_observation' => $observation->getTypeObservation(),
            'gravite' => $observation->getGravite(), 'description' => $observation->getDescription(),
            'date_observation' => $observation->getDateObservation(), 'photo' => $obs['photo'],
            'id_parcelle' => $observation->getIdParcelle()];
}

$parcelles = (new ParcelleC())->listeParcelles();
$retour = 'listeObservations.php';
$titre = $id > 0 ? 'Modifier une observation' : 'Ajouter une observation';
$pageActive = 'observations';
require '../layout/back_haut.php';
?>
<div class="carte carte-form carte-form-large">
    <h2><?= $id > 0 ? 'Observation n°' . $id : 'Nouvelle observation' ?></h2>
    <?php require '../partials/form_observation.php'; ?>
</div>
<?php require '../layout/bas.php'; ?>
