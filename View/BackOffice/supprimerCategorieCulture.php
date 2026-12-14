<?php
// DELETE (Back Office) : refusé si la catégorie contient encore des cultures (règle CA2)
require_once '../../session.php';
require_once '../../Controller/CategorieCultureC.php';
exigerAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    $kc = new CategorieCultureC();
    if ($kc->supprimerCategorie((int) ($_POST['id'] ?? 0))) {
        message('Catégorie supprimée.');
    } else {
        message("Suppression impossible : cette catégorie contient encore des cultures.", 'erreur');
    }
}
header('Location: listeCategoriesCulture.php');
exit;
