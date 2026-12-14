<?php
// CREATE + UPDATE (Back Office) : recommandation d'une semence pour n'importe quelle parcelle
require_once '../../session.php';
require_once '../../Controller/RecommandationSemenceC.php';
require_once '../../Controller/ParcelleC.php';
exigerAdmin();

$rc = new RecommandationSemenceC();
$id = (int) ($_GET['id'] ?? 0);
$erreurs = [];
$reco = ['id_parcelle' => 0, 'id_semence' => 0, 'statut' => 'proposée', 'commentaire' => ''];

if ($id > 0) {
    $reco = $rc->getRecommandation($id);
    if (!$reco) {
        message('Recommandation introuvable.', 'erreur');
        header('Location: listeRecommandations.php');
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    $recommandation = new RecommandationSemence(
        (int) ($_POST['id_parcelle'] ?? 0),
        (int) ($_POST['id_semence'] ?? 0),
        trim($_POST['statut'] ?? ''),
        trim($_POST['commentaire'] ?? '')
    );
    $erreurs = $rc->validerRecommandation($recommandation, $id);

    if (empty($erreurs)) {
        if ($id > 0) {
            $rc->modifierRecommandation($recommandation, $id);
            message('Recommandation modifiée.');
        } else {
            $rc->ajouterRecommandation($recommandation);
            message('Recommandation ajoutée.');
        }
        header('Location: listeRecommandations.php');
        exit;
    }
    $reco = ['id_parcelle' => $recommandation->getIdParcelle(), 'id_semence' => $recommandation->getIdSemence(),
             'statut' => $recommandation->getStatut(), 'commentaire' => $recommandation->getCommentaire()];
}

$parcelles = (new ParcelleC())->listeParcelles();
$semences = (new SemenceC())->listeSemences();
$titre = $id > 0 ? 'Modifier une recommandation' : 'Ajouter une recommandation';
$pageActive = 'recommandations';
$retour = 'listeRecommandations.php';
require '../layout/back_haut.php';
?>
<div class="carte carte-form">
    <h2><?= $id > 0 ? 'Recommandation n°' . $id : 'Nouvelle recommandation' ?></h2>
    <?php require '../partials/form_recommandation.php'; ?>
</div>
<?php require '../layout/bas.php'; ?>
