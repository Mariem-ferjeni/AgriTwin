<?php
// CREATE + UPDATE (Front Office) : ajout (?parcelle=X facultatif) ou modification (?id=Y) d'une observation
require_once '../../session.php';
require_once '../../Controller/ParcelleC.php';
require_once '../../Controller/ObservationC.php';
exigerAgriculteur();

$oc = new ObservationC();
$id = (int) ($_GET['id'] ?? 0);
$erreurs = [];
$obs = ['titre' => '', 'type_observation' => '', 'gravite' => '', 'description' => '', 'date_observation' => date('Y-m-d'),
        'photo' => null, 'id_parcelle' => (int) ($_GET['parcelle'] ?? 0)];

if ($id > 0) {
    $obs = $oc->getObservation($id, $_SESSION['id']);     // seulement SES observations
    if (!$obs) {
        message('Observation introuvable.', 'erreur');
        header('Location: journal.php');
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
    $erreurs = $oc->validerObservation($observation, $id, $_SESSION['id']);     // règle OB1 : SES parcelles

    if (empty($erreurs)) {
        // Règle OB4 : la photo n'est enregistrée que si le reste du formulaire est valide
        [$photo, $erreurPhoto] = ObservationC::traiterPhoto($_FILES['photo'] ?? null, $obs['photo'], !empty($_POST['retirer_photo']));
        if ($erreurPhoto) {
            $erreurs['photo'] = $erreurPhoto;
        } else {
            $observation->setPhoto($photo);
            if ($id > 0) {
                $oc->modifierObservation($observation, $id);
                message('Observation modifiée.');
            } else {
                $id = $oc->ajouterObservation($observation);
                message('Observation ajoutée au journal. Vous pouvez maintenant noter les actions décidées.');
            }
            header('Location: observation.php?id=' . $id);
            exit;
        }
    }
    $obs = ['titre' => $observation->getTitre(), 'type_observation' => $observation->getTypeObservation(),
            'gravite' => $observation->getGravite(), 'description' => $observation->getDescription(),
            'date_observation' => $observation->getDateObservation(), 'photo' => $obs['photo'],
            'id_parcelle' => $observation->getIdParcelle()];
}

$parcelles = (new ParcelleC())->listeParcelles($_SESSION['id']);
$retour = $id > 0 ? 'observation.php?id=' . $id : 'journal.php';
$titre = $id > 0 ? 'Modifier une observation' : 'Nouvelle observation';
$pageActive = 'journal';
require '../layout/front_haut.php';
?>
<div class="carte carte-form carte-form-large">
    <h2><?= $titre ?></h2>
    <?php require '../partials/form_observation.php'; ?>
</div>
<?php require '../layout/bas.php'; ?>
