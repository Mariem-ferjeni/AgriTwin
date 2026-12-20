<?php
// Recherche globale de l'administrateur : toutes les données du site
require_once '../../session.php';
require_once '../../Controller/RechercheC.php';
exigerAdmin();
$haut = 'back_haut';
$idRecherche = null;
require '../partials/resultats_recherche.php';
