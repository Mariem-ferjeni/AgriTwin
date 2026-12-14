<?php
// DELETE (Back Office) : suppression d'un utilisateur (formulaire POST uniquement)
require_once '../../session.php';
require_once '../../Controller/UtilisateurC.php';
exigerAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    $id = (int) ($_POST['id'] ?? 0);

    // Règle métier : un administrateur ne peut pas supprimer son propre compte
    if ($id == $_SESSION['id']) {
        message('Vous ne pouvez pas supprimer votre propre compte.', 'erreur');
    } else {
        $uc = new UtilisateurC();
        $uc->supprimerUtilisateur($id);
        message('Utilisateur supprimé (ainsi que ses exploitations).');
    }
}
header('Location: listeUtilisateurs.php');
exit;
