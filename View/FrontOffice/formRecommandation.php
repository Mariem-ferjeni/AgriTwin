<?php
// CREATE + UPDATE (Front Office) : recommandation sur une de SES parcelles (?parcelle=X) ou modification (?id=Y)
require_once '../../session.php';
require_once '../../Controller/RecommandationSemenceC.php';
require_once '../../Controller/ParcelleC.php';
exigerAgriculteur();

$rc = new RecommandationSemenceC();
$id = (int) ($_GET['id'] ?? 0);
$erreurs = [];
$reco = ['id_parcelle' => (int) ($_GET['parcelle'] ?? 0), 'id_semence' => 0, 'statut' => 'proposée', 'commentaire' => ''];

if ($id > 0) {
    $reco = $rc->getRecommandation($id, $_SESSION['id']);     // seulement SES recommandations
    if (!$reco) {
        message('Recommandation introuvable.', 'erreur');
        header('Location: recommandations.php');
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
    $erreurs = $rc->validerRecommandation($recommandation, $id, $_SESSION['id']);

    if (empty($erreurs)) {
        if ($id > 0) {
            $rc->modifierRecommandation($recommandation, $id);
            message('Recommandation modifiée.');
        } else {
            $rc->ajouterRecommandation($recommandation);
            message('Recommandation ajoutée.');
        }
        header('Location: recommandations.php?parcelle=' . $recommandation->getIdParcelle());
        exit;
    }
    $reco = ['id_parcelle' => $recommandation->getIdParcelle(), 'id_semence' => $recommandation->getIdSemence(),
             'statut' => $recommandation->getStatut(), 'commentaire' => $recommandation->getCommentaire()];
}

$parcelles = (new ParcelleC())->listeParcelles($_SESSION['id']);
$semences = (new SemenceC())->listeSemences();
$titre = $id > 0 ? 'Modifier une recommandation' : 'Nouvelle recommandation';
$pageActive = 'semences';
$retour = 'recommandations.php';
require '../layout/front_haut.php';
?>
<div class="carte carte-form">
    <h2><?= $titre ?></h2>
    <?php require '../partials/form_recommandation.php'; ?>
</div>
<?php require '../layout/bas.php'; ?>
