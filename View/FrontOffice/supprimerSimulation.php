<?php
// DELETE (Front Office) : suppression d'une simulation d'une de SES parcelles

// Chargement de la session et du contrôleur des simulations.
require_once '../../session.php';
require_once '../../Controller/SimulationC.php';

// Cette page est réservée aux agriculteurs connectés.
exigerAgriculteur();

// Vérification que le formulaire a été envoyé avec la méthode POST.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Vérification du jeton CSRF pour protéger l'opération de suppression.
    verifierCsrf();

    // Création du contrôleur des simulations.
    $smc = new SimulationC();

    // Récupération de l'identifiant de la simulation envoyée par le formulaire.
    $id = (int) ($_POST['id'] ?? 0);

    // Vérification que la simulation existe et appartient à l'agriculteur connecté.
    if ($smc->getSimulation($id, $_SESSION['id'])) {     // vérification du propriétaire

        // Suppression de la simulation à travers le contrôleur.
        $smc->supprimerSimulation($id);

        // Affichage d'un message de confirmation après l'appel à la méthode.
        message('Simulation supprimée.');
    } else {

        // Si la simulation n'existe pas ou n'appartient pas à cet agriculteur.
        message('Simulation introuvable.', 'erreur');
    }
}

// Retour à la liste des simulations après le traitement.
header('Location: mesSimulations.php');
exit;