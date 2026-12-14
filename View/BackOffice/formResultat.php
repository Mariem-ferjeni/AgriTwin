<?php
// UPDATE (Back Office) : commentaire et choix « retenu » d'un résultat

// Démarre ou vérifie la session de l'utilisateur.
require_once '../../session.php';

// Charge le contrôleur qui contient les opérations sur les résultats.
require_once '../../Controller/ResultatSimulationC.php';

// Vérifie que l'utilisateur connecté possède le rôle administrateur.
exigerAdmin();

// Crée un objet du contrôleur des résultats.
$rc = new ResultatSimulationC();

// Récupère l'identifiant du résultat depuis l'URL.
// Si aucun identifiant n'est fourni, la valeur sera 0.
$id = (int) ($_GET['id'] ?? 0);

// Recherche le résultat correspondant à cet identifiant dans la base de données.
$res = $rc->getResultat($id);

// Vérifie si le résultat existe.
if (!$res) {
    // Affiche un message d'erreur si le résultat est introuvable.
    message('Résultat introuvable.', 'erreur');

    // Redirige l'administrateur vers la liste des résultats.
    header('Location: listeResultats.php');
    exit;
}

// Initialise un tableau qui contiendra les éventuelles erreurs de validation.
$erreurs = [];

// Vérifie si le formulaire a été envoyé avec la méthode POST.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Vérifie le jeton CSRF pour protéger le formulaire contre les requêtes frauduleuses.
    verifierCsrf();

    // Récupère le commentaire envoyé et supprime les espaces au début et à la fin.
    $commentaire = trim($_POST['commentaire'] ?? '');

    // Vérifie si la case « retenu » a été cochée.
    // Si elle est cochée, $retenu vaut true, sinon false.
    $retenu = isset($_POST['retenu']);

    // Vérifie les règles de validation du commentaire avec le contrôleur.
    $erreurs = $rc->validerCommentaire($commentaire);

    // Si aucune erreur n'a été détectée, on peut modifier le résultat.
    if (empty($erreurs)) {

        // Met à jour uniquement le commentaire et le statut retenu du résultat.
        // L'identifiant de la simulation est conservé.
        $rc->modifierResultat($id, $res['id_simulation'], $commentaire, $retenu);

        // Affiche un message de confirmation.
        message('Résultat mis à jour.');

        // Redirige vers la liste des résultats après la modification.
        header('Location: listeResultats.php');
        exit;
    }

    // En cas d'erreur, conserve les valeurs saisies pour les réafficher dans le formulaire.
    $res['commentaire'] = $commentaire;
    $res['retenu'] = $retenu;
}

// Définit le titre de la page avec le numéro du résultat.
$titre = 'Résultat n°' . $id;

// Indique que la rubrique active dans le menu est celle des résultats.
$pageActive = 'resultats';

// Définit la page de retour vers la liste des résultats.
$retour = 'listeResultats.php';

// Charge la partie supérieure du layout Back Office (en-tête, menu, etc.).
require '../layout/back_haut.php';
?>

<!-- Conteneur visuel de la carte contenant les informations du résultat -->
<div class="carte carte-form">

    <!-- Affiche le nom de la simulation et le nom complet de son propriétaire.
         htmlspecialchars protège l'affichage contre l'injection de code HTML. -->
    <h2><?= htmlspecialchars($res['simulation_nom']) ?> <small class="muted">— <?= htmlspecialchars($res['proprietaire_prenom'] . ' ' . $res['proprietaire_nom']) ?></small></h2>

    <!-- Intègre le formulaire partagé pour modifier le commentaire et le statut retenu. -->
    <?php require '../partials/form_resultat.php'; ?>
</div>

<!-- Charge la partie inférieure du layout (fermeture de la page, scripts, etc.). -->
<?php require '../layout/bas.php'; ?>