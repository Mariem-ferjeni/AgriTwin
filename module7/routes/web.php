<?php

require_once __DIR__ . '/../models/Observation.php';
require_once __DIR__ . '/../models/ActionAgricole.php';

require_once __DIR__ . '/../controllers/ObservationController.php';
require_once __DIR__ . '/../controllers/ActionController.php';

$page = $_GET['page'] ?? 'observations';
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

switch ($page) {

    case 'observations':
        $model = new Observation($connexion);
        $controller = new ObservationController($model);
        $controller->index();
        break;

    case 'observation-ajouter':
        $model = new Observation($connexion);
        $controller = new ObservationController($model);
        $controller->create();
        break;

    case 'observation-modifier':
        $model = new Observation($connexion);
        $controller = new ObservationController($model);
        $controller->edit($id);
        break;

    case 'observation-details':
        $model = new Observation($connexion);
        $controller = new ObservationController($model);
        $controller->show($id);
        break;

    case 'observation-supprimer':
        $model = new Observation($connexion);
        $controller = new ObservationController($model);
        $controller->delete($id);
        break;

    case 'actions':
        $model = new ActionAgricole($connexion);
        $controller = new ActionController($model);
        $controller->index();
        break;

    case 'action-ajouter':
        $model = new ActionAgricole($connexion);
        $controller = new ActionController($model);
        $controller->create();
        break;

    case 'action-modifier':
        $model = new ActionAgricole($connexion);
        $controller = new ActionController($model);
        $controller->edit($id);
        break;

    case 'action-details':
        $model = new ActionAgricole($connexion);
        $controller = new ActionController($model);
        $controller->show($id);
        break;

    case 'action-supprimer':
        $model = new ActionAgricole($connexion);
        $controller = new ActionController($model);
        $controller->delete($id);
        break;

    case 'action-statut':
        $model = new ActionAgricole($connexion);
        $controller = new ActionController($model);
        $controller->status($id);
        break;

    default:
        echo "Page introuvable";
        break;
}
