<?php
// DELETE (Back Office) : suppression d'un résultat
// La suppression est refusée si c'est le dernier résultat de sa simulation (règle R2).

// Charge la session et les fonctions de sécurité.
require_once '../../session.php';

// Charge le contrôleur qui gère les résultats de simulation.
require_once '../../Controller/ResultatSimulationC.php';

// Vérifie que seul un administrateur peut effectuer cette action.
exigerAdmin();

// Vérifie que la requête envoyée utilise la méthode POST.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Vérifie le jeton CSRF pour protéger la suppression contre les requêtes frauduleuses.
    verifierCsrf();

    // Crée un objet du contrôleur des résultats.
    $rc = new ResultatSimulationC();

    // Récupère le résultat à supprimer à partir de son identifiant envoyé par le formulaire.
    // Si aucun identifiant n'est fourni, la valeur sera 0.
    $res = $rc->getResultat((int) ($_POST['id'] ?? 0));

    // Vérifie si le résultat existe dans la base de données.
    if (!$res) {

        // Affiche un message d'erreur si le résultat est introuvable.
        message('Résultat introuvable.', 'erreur');

    // Si le résultat existe, demande au contrôleur de le supprimer.
    } elseif ($rc->supprimerResultat($res['id_resultat'], $res['id_simulation'])) {

        // Affiche un message de confirmation si la suppression a réussi.
        message('Résultat supprimé.');

    } else {

        // Si la suppression échoue, affiche un message.
        // Cela peut arriver lorsque le résultat est le dernier de sa simulation.
        message('Suppression impossible : une simulation garde toujours au moins un résultat.', 'erreur');
    }
}

// Dans tous les cas, redirige vers la liste des résultats.
header('Location: listeResultats.php');
exit;