<?php
// Bonus Module 6 : notifications de l'agriculteur connecté (READ, UPDATE « lue », DELETE)
require_once '../../session.php';
require_once '../../Controller/NotificationC.php';
exigerAgriculteur();
$haut = 'front_haut';
require '../partials/liste_notifications.php';
