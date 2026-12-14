<?php
// Bonus Module 6 : notifications de l'administrateur (conseils à valider)
require_once '../../session.php';
require_once '../../Controller/NotificationC.php';
exigerAdmin();
$haut = 'back_haut';
require '../partials/liste_notifications.php';
