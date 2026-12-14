<?php
// DELETE (Front Office) : suppression d'un résultat d'une de SES simulations (refusée si c'est le dernier : règle R2)

// Chargement de la session et du contrôleur des résultats.
require_once '../../session.php';
require_once '../../Controller/ResultatSimulationC.php';

// Cette page est réservée aux agriculteurs connectés.
exigerAgriculteur();

// Par défaut, après le traitement, on retourne à la liste des simulations.
$retour = 'mesSimulations.php';

// Vérification que la requête est envoyée avec la méthode POST.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Vérification du jeton CSRF pour sécuriser la suppression.
    verifierCsrf();

    // Création du contrôleur des résultats.
    $rc = new ResultatSimulationC();

    // Récupération du résultat demandé en vérifiant qu'il appartient à l'agriculteur connecté.
    $res = $rc->getResultat((int) ($_POST['id'] ?? 0), $_SESSION['id']);     // vérification du propriétaire

    // Si le résultat n'existe pas ou n'appartient pas à cet agriculteur.
    if (!$res) {
        message('Résultat introuvable.', 'erreur');
    } else {

        // Si le résultat existe, on prépare le retour vers la page de sa simulation.
        $retour = 'simulation.php?id=' . $res['id_simulation'];

        // Appel de la méthode de suppression du contrôleur.
        // Elle vérifie notamment la règle R2 : une simulation doit garder au moins un résultat.
        if ($rc->supprimerResultat($res['id_resultat'], $res['id_simulation'])) {

            // Si la suppression a réussi, affichage d'un message de confirmation.
            message('Résultat supprimé.');
        } else {

            // Si la suppression est refusée, affichage d'un message d'erreur.
            message('Suppression impossible : une simulation garde toujours au moins un résultat.', 'erreur');
        }
    }
}

// Redirection vers la page prévue : la simulation concernée ou la liste des simulations.
header('Location: ' . $retour);
exit;