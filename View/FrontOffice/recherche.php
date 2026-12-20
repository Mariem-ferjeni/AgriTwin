<?php
// Recherche globale de l'agriculteur connecté : SES données, les conseils publiés et les catalogues
require_once '../../session.php';
require_once '../../Controller/RechercheC.php';
exigerAgriculteur();
$haut = 'front_haut';
$idRecherche = $_SESSION['id'];
require '../partials/resultats_recherche.php';
