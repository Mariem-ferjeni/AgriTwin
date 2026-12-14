<?php
// CREATE + UPDATE (Back Office) : l'admin rédige un conseil ou modifie n'importe quel conseil (statut compris)
require_once '../../session.php';
require_once '../../Controller/ConseilAgricoleC.php';
require_once '../../Controller/CategorieConseilC.php';
exigerAdmin();

$cc = new ConseilAgricoleC();
$id = (int) ($_GET['id'] ?? 0);
$erreurs = [];
$conseil = ['titre' => '', 'contenu' => '', 'type_culture' => '', 'saison' => '', 'statut' => 'publié', 'id_categorie_conseil' => 0,
            'id_utilisateur' => $_SESSION['id']];

if ($id > 0) {
    $conseil = $cc->getConseil($id);
    if (!$conseil) {
        message('Conseil introuvable.', 'erreur');
        header('Location: listeConseils.php');
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    // L'auteur d'un conseil existant ne change pas ; un nouveau conseil a l'admin connecté pour auteur
    $nouveau = new ConseilAgricole(
        trim($_POST['titre'] ?? ''),
        trim($_POST['contenu'] ?? ''),
        $_POST['type_culture'] ?? '',
        $_POST['saison'] ?? '',
        $_POST['statut'] ?? '',
        (int) ($_POST['id_categorie_conseil'] ?? 0),
        $conseil['id_utilisateur']
    );
    $erreurs = $cc->validerConseil($nouveau, $id);

    if (empty($erreurs)) {
        if ($id > 0) {
            $cc->modifierConseil($nouveau, $id);
            message('Conseil modifié.');
        } else {
            $cc->ajouterConseil($nouveau);
            message('Conseil ajouté.');
        }
        header('Location: listeConseils.php');
        exit;
    }
    $conseil = ['titre' => $nouveau->getTitre(), 'contenu' => $nouveau->getContenu(), 'type_culture' => $nouveau->getTypeCulture(),
                'saison' => $nouveau->getSaison(), 'statut' => $nouveau->getStatut(),
                'id_categorie_conseil' => $nouveau->getIdCategorieConseil(), 'id_utilisateur' => $nouveau->getIdUtilisateur()];
}

$categories = (new CategorieConseilC())->listeCategories();
$avecStatut = true;
$retour = 'listeConseils.php';
$titre = $id > 0 ? 'Modifier un conseil' : 'Ajouter un conseil';
$pageActive = 'conseils';
require '../layout/back_haut.php';
?>
<div class="carte carte-form carte-form-large">
    <h2><?= $id > 0 ? 'Conseil n°' . $id : 'Nouveau conseil' ?></h2>
    <?php require '../partials/form_conseil.php'; ?>
</div>
<?php require '../layout/bas.php'; ?>
