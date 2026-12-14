<?php
// UPDATE (Front Office) : commentaire et choix « retenu » d'un résultat d'une de SES simulations

// Charge la session et les fonctions de sécurité.
require_once '../../session.php';

// Charge le contrôleur qui gère les résultats de simulation.
require_once '../../Controller/ResultatSimulationC.php';

// Vérifie que l'utilisateur connecté est un agriculteur.
exigerAgriculteur();

// Crée un objet du contrôleur des résultats.
$rc = new ResultatSimulationC();

// Récupère l'identifiant du résultat depuis l'URL.
// Si aucun identifiant n'est fourni, la valeur sera 0.
$id = (int) ($_GET['id'] ?? 0);

// Récupère le résultat uniquement s'il appartient à l'agriculteur connecté.
// $_SESSION['id'] représente l'identifiant de l'utilisateur connecté.
$res = $rc->getResultat($id, $_SESSION['id']);

// Vérifie si le résultat existe et appartient bien à cet agriculteur.
if (!$res) {

    // Affiche un message d'erreur si le résultat est introuvable ou ne lui appartient pas.
    message('Résultat introuvable.', 'erreur');

    // Redirige vers la liste des simulations de l'agriculteur.
    header('Location: mesSimulations.php');
    exit;
}

// Initialise le tableau qui contiendra les éventuelles erreurs.
$erreurs = [];

// Vérifie si le formulaire a été envoyé avec la méthode POST.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Vérifie le jeton CSRF pour protéger le formulaire contre les requêtes frauduleuses.
    verifierCsrf();

    // Récupère le commentaire saisi et supprime les espaces inutiles au début et à la fin.
    $commentaire = trim($_POST['commentaire'] ?? '');

    // Vérifie si la case « retenu » a été cochée.
    // Si elle est cochée, $retenu vaut true, sinon false.
    $retenu = isset($_POST['retenu']);

    // Vérifie que le commentaire respecte les règles de validation définies dans le contrôleur.
    $erreurs = $rc->validerCommentaire($commentaire);

    // Si aucune erreur n'est détectée, on peut enregistrer les modifications.
    if (empty($erreurs)) {

        // Modifie le commentaire et le statut retenu du résultat.
        // L'identifiant de la simulation associée est conservé.
        $rc->modifierResultat($id, $res['id_simulation'], $commentaire, $retenu);

        // Affiche un message de confirmation.
        message('Résultat mis à jour.');

        // Redirige vers la page de détail de la simulation concernée.
        header('Location: simulation.php?id=' . $res['id_simulation']);
        exit;
    }

    // Si la validation échoue, conserve les valeurs saisies pour les réafficher dans le formulaire.
    $res['commentaire'] = $commentaire;
    $res['retenu'] = $retenu;
}

// Définit le titre de la page.
$titre = 'Annoter un résultat';

// Indique que la rubrique active du menu est celle des simulations.
$pageActive = 'simulations';

// Définit le lien de retour vers la simulation concernée.
$retour = 'simulation.php?id=' . $res['id_simulation'];

// Charge la partie supérieure du layout Front Office.
require '../layout/front_haut.php';
?>

<!-- Conteneur du formulaire de modification du résultat -->
<div class="carte carte-form">

    <!-- Affiche le nom de la simulation à laquelle appartient le résultat -->
    <h2><?= htmlspecialchars($res['simulation_nom']) ?></h2>

    <!-- Intègre le formulaire partagé pour modifier le commentaire et le statut retenu -->
    <?php require '../partials/form_resultat.php'; ?>
</div>

<!-- Charge la partie inférieure du layout Front Office -->
<?php require '../layout/bas.php'; ?>