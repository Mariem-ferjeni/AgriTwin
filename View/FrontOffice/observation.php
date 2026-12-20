<?php
// READ (Front Office) : une observation de SES parcelles, sa photo et ses actions
require_once '../../session.php';
require_once '../../Controller/ObservationC.php';
require_once '../../Controller/ActionAgricoleC.php';
exigerAgriculteur();

$o = (new ObservationC())->getObservation((int) ($_GET['id'] ?? 0), $_SESSION['id']);     // règle OB1
if (!$o) {
    message('Observation introuvable.', 'erreur');
    header('Location: journal.php');
    exit;
}
$actions = (new ActionAgricoleC())->listeActions($_SESSION['id'], $o['id_observation']);
$etat = ObservationC::etat($o);

$titre = $o['titre'];
$pageActive = 'journal';
require '../layout/front_haut.php';
?>
<a class="action" href="journal.php"><?= icone('retour') ?> Journal de bord</a>

<section class="bandeau">
    <img class="bandeau-photo" src="<?= ObservationC::urlPhoto($o) ?>" alt="">
    <h1><?= htmlspecialchars($o['titre']) ?></h1>
    <p><?= date('d/m/Y', strtotime($o['date_observation'])) ?> · <a href="parcelle.php?id=<?= $o['id_parcelle'] ?>"><?= htmlspecialchars($o['parcelle_nom']) ?></a>
        (<?= htmlspecialchars($o['exploitation_nom']) ?>)<br>
        <span class="badge <?= ObservationC::classeEtat($etat) ?>"><?= $etat ?></span>
        <span class="badge <?= ObservationC::classeGravite($o['gravite']) ?>">gravité <?= $o['gravite'] ?></span>
        <span class="badge"><?= htmlspecialchars($o['type_observation']) ?></span></p>
</section>

<!-- Frise de suivi : observation, actions dans l'ordre des dates prévues, puis résolution -->
<section class="carte espace-bas">
    <h2><?= icone('calendrier') ?> Suivi</h2>
    <div class="occupation-ligne"><span>Actions terminées</span><strong><?= $o['nb_terminees'] ?> sur <?= $o['nb_actions'] ?></strong></div>
    <div class="progression"><span style="width: <?= ObservationC::progression($o) ?>%"></span></div>
    <ol class="frise">
        <li class="fait"><strong>Observée</strong><small><?= date('d/m/Y', strtotime($o['date_observation'])) ?></small></li>
        <?php foreach ($actions as $a): ?>
            <li class="<?= $a['statut'] === 'terminée' ? 'fait' : (ActionAgricoleC::enRetard($a) ? 'retard' : '') ?>">
                <strong><?= htmlspecialchars($a['nom_action']) ?></strong>
                <small>prévue le <?= date('d/m/Y', strtotime($a['date_action'])) ?><br><?= ActionAgricoleC::enRetard($a) ? 'en retard' : $a['statut'] ?></small></li>
        <?php endforeach; ?>
        <?php if (empty($actions)): ?><li><strong>Action à décider</strong><small>aucune action pour l'instant</small></li><?php endif; ?>
        <li class="<?= $etat === 'résolue' ? 'fait' : '' ?>"><strong><?= $etat === 'résolue' ? 'Résolue' : 'À résoudre' ?></strong>
            <small><?= $etat === 'résolue' ? 'toutes les actions sont terminées' : 'quand toutes les actions seront terminées' ?></small></li>
    </ol>
</section>

<div class="grille-2">
    <div class="carte">
        <h2><?= icone('observation') ?> Ce qui a été observé</h2>
        <p><?= nl2br(htmlspecialchars($o['description'])) ?></p>
        <?php if ($o['photo']): ?>
            <img class="photo-observation" src="<?= ObservationC::urlPhoto($o) ?>" alt="Photo de l'observation">
        <?php endif; ?>
        <div class="actions-page">
            <a class="bouton bouton-clair" href="formObservation.php?id=<?= $o['id_observation'] ?>"><?= icone('modifier') ?> Modifier</a>
            <form method="POST" action="supprimerObservation.php" class="en-ligne" onsubmit="return confirm('Supprimer cette observation et ses <?= count($actions) ?> action(s) ?')">
                <?= champCsrf() ?>
                <input type="hidden" name="id" value="<?= $o['id_observation'] ?>">
                <button type="submit" class="action supprimer"><?= icone('supprimer') ?> Supprimer</button>
            </form>
        </div>
    </div>

    <div class="carte">
        <h2><?= icone('action') ?> Actions décidées (<?= count($actions) ?>)</h2>
        <?php if (empty($actions)): ?>
            <p class="muted">Aucune action pour l'instant : cette observation est « à traiter ».</p>
        <?php endif; ?>
        <?php foreach ($actions as $a): ?>
            <div class="ligne-action">
                <div>
                    <strong><?= htmlspecialchars($a['nom_action']) ?></strong>
                    <span class="badge <?= ActionAgricoleC::classeStatut($a) ?>"><?= ActionAgricoleC::enRetard($a) ? 'en retard' : $a['statut'] ?></span>
                    <span class="sous-texte"><?= date('d/m/Y', strtotime($a['date_action'])) ?><?= $a['description'] !== '' ? ' · ' . htmlspecialchars($a['description']) : '' ?></span>
                </div>
                <div class="nowrap">
                    <?php if (ActionAgricoleC::peutTerminer($a)): ?>
                        <form method="POST" action="statutAction.php" class="en-ligne">
                            <?= champCsrf() ?>
                            <input type="hidden" name="id" value="<?= $a['id_action'] ?>">
                            <button type="submit" class="action" title="Marquer comme terminée"><?= icone('action') ?> Terminer</button>
                        </form>
                    <?php endif; ?>
                    <a class="action" href="formAction.php?id=<?= $a['id_action'] ?>" title="Modifier"><?= icone('modifier') ?></a>
                    <form method="POST" action="supprimerAction.php" class="en-ligne" onsubmit="return confirm('Supprimer cette action ?')">
                        <?= champCsrf() ?>
                        <input type="hidden" name="id" value="<?= $a['id_action'] ?>">
                        <button type="submit" class="action supprimer" title="Supprimer"><?= icone('supprimer') ?></button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
        <div class="actions-page">
            <a class="bouton" href="formAction.php?observation=<?= $o['id_observation'] ?>"><?= icone('ajouter') ?> Ajouter une action</a>
        </div>
    </div>
</div>
<?php require '../layout/bas.php'; ?>
