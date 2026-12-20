<?php
// UPDATE (Front Office) : marquer une action comme terminée en un clic (mêmes règles que le formulaire)
require_once '../../session.php';
require_once '../../Controller/ActionAgricoleC.php';
exigerAgriculteur();

$retour = 'journal.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    $ac = new ActionAgricoleC();
    $a = $ac->getAction((int) ($_POST['id'] ?? 0), $_SESSION['id']);     // vérification du propriétaire
    if ($a) {
        $retour = 'observation.php?id=' . $a['id_observation'];
        if (is_string($_POST['journal'] ?? null)) {
            // Clic depuis le journal : on y revient avec les mêmes filtres (seuls les filtres connus sont gardés)
            parse_str($_POST['journal'], $filtres);
            $filtres = array_intersect_key($filtres, array_flip(['recherche', 'parcelle', 'type', 'gravite', 'etat']));
            $retour = 'journal.php?' . http_build_query($filtres) . '#observation-' . $a['id_observation'];
        }
        $action = new ActionAgricole($a['nom_action'], $a['description'], $a['date_action'], 'terminée', $a['id_observation']);
        $erreurs = $ac->validerAction($action, $_SESSION['id']);     // règle AC3 : pas « terminée » dans le futur
        if (empty($erreurs)) {
            $ac->modifierAction($action, $a['id_action']);
            message('Action terminée.');
        } else {
            message(reset($erreurs), 'erreur');
        }
    } else {
        message('Action introuvable.', 'erreur');
    }
}
header('Location: ' . $retour);
exit;
