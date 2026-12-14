<?php
// DELETE (Back Office) : refusé si la catégorie contient encore des conseils (règle CC2)
require_once '../../session.php';
require_once '../../Controller/CategorieConseilC.php';
exigerAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    if ((new CategorieConseilC())->supprimerCategorie((int) ($_POST['id'] ?? 0))) {
        message('Catégorie supprimée.');
    } else {
        message('Suppression impossible : cette catégorie contient encore des conseils.', 'erreur');
    }
}
header('Location: listeCategoriesConseil.php');
exit;
