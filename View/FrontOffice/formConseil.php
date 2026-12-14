<?php
// CREATE + UPDATE (Front Office) : l'agriculteur propose ou modifie un de SES conseils
require_once '../../session.php';
require_once '../../Controller/ConseilAgricoleC.php';
require_once '../../Controller/CategorieConseilC.php';
exigerAgriculteur();

$cc = new ConseilAgricoleC();
$id = (int) ($_GET['id'] ?? 0);
$erreurs = [];
$conseil = ['titre' => '', 'contenu' => '', 'type_culture' => '', 'saison' => '', 'statut' => 'en attente', 'id_categorie_conseil' => 0];

if ($id > 0) {
    $conseil = $cc->getConseil($id);
    // Règle CO4 : seulement SES conseils
    if (!$conseil || $conseil['id_utilisateur'] != $_SESSION['id']) {
        message('Conseil introuvable.', 'erreur');
        header('Location: mesConseils.php');
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    // Règle CO3 : un conseil d'agriculteur est toujours (re)mis « en attente » ; l'auteur vient de la session
    $nouveau = new ConseilAgricole(
        trim($_POST['titre'] ?? ''),
        trim($_POST['contenu'] ?? ''),
        $_POST['type_culture'] ?? '',
        $_POST['saison'] ?? '',
        'en attente',
        (int) ($_POST['id_categorie_conseil'] ?? 0),
        $_SESSION['id']
    );
    $erreurs = $cc->validerConseil($nouveau, $id);

    if (empty($erreurs)) {
        if ($id > 0) {
            $cc->modifierConseil($nouveau, $id);
            message('Conseil modifié : il attend de nouveau la validation de l\'administrateur.');
        } else {
            $cc->ajouterConseil($nouveau);
            message('Conseil envoyé : il sera publié après validation par l\'administrateur.');
        }
        header('Location: mesConseils.php');
        exit;
    }
    $conseil = ['titre' => $nouveau->getTitre(), 'contenu' => $nouveau->getContenu(), 'type_culture' => $nouveau->getTypeCulture(),
                'saison' => $nouveau->getSaison(), 'statut' => 'en attente', 'id_categorie_conseil' => $nouveau->getIdCategorieConseil()];
}

$categories = (new CategorieConseilC())->listeCategories();
$avecStatut = false;
$retour = 'mesConseils.php';
$titre = $id > 0 ? 'Modifier mon conseil' : 'Proposer un conseil';
$pageActive = 'conseils';
require '../layout/front_haut.php';
?>
<div class="carte carte-form carte-form-large">
    <h2><?= $titre ?></h2>
    <?php require '../partials/form_conseil.php'; ?>
</div>
<?php require '../layout/bas.php'; ?>
