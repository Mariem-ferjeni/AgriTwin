<?php
// DELETE (Back Office) : suppression d'une simulation

// Charge la session et les fonctions de sécurité.
require_once '../../session.php';

// Charge le contrôleur qui gère les simulations.
require_once '../../Controller/SimulationC.php';

// Vérifie que seul un administrateur peut effectuer cette action.
exigerAdmin();

// Vérifie que la requête envoyée utilise la méthode POST.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Vérifie le jeton CSRF pour sécuriser la suppression.
    verifierCsrf();

    // Crée un objet du contrôleur SimulationC et appelle la méthode de suppression.
    // L'identifiant de la simulation est récupéré depuis le formulaire POST.
    // Si aucun identifiant n'est fourni, la valeur sera 0.
    (new SimulationC())->supprimerSimulation((int) ($_POST['id'] ?? 0));

    // Affiche un message de confirmation après l'appel à la méthode de suppression.
    message('Simulation supprimée.');
}

// Redirige vers la liste des simulations.
header('Location: listeSimulations.php');
exit;