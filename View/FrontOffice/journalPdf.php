<?php
// Bonus Module 7 : export PDF du journal de bord.
// Page « rapport » au format A4 (mêmes filtres que journal.php). Le bouton appelle window.print() :
// le navigateur propose « Enregistrer au format PDF ». Aucune bibliothèque à installer, accents et photos compris.
require_once '../../session.php';
require_once '../../Controller/ParcelleC.php';
require_once '../../Controller/ObservationC.php';
require_once '../../Controller/ActionAgricoleC.php';
require_once '../../Controller/RechercheC.php';
require_once '../layout/icones.php';
exigerAgriculteur();

$filtreParcelle = (int) ($_GET['parcelle'] ?? 0);
$filtreType = $_GET['type'] ?? '';
$filtreGravite = $_GET['gravite'] ?? '';
$filtreEtat = in_array($_GET['etat'] ?? '', ObservationC::ETATS, true) ? $_GET['etat'] : '';
$liste = ObservationC::filtrerParEtat((new ObservationC())->listeObservations($_SESSION['id'], $filtreParcelle, $filtreType, $filtreGravite), $filtreEtat);
$recherche = RechercheC::saisie();
$liste = RechercheC::filtrer($liste, ['titre', 'description', 'type_observation', 'parcelle_nom', 'exploitation_nom'], $recherche);

// Actions de SES observations, rangées par observation (comme dans journal.php)
$actionsParObservation = [];
foreach ((new ActionAgricoleC())->listeActions($_SESSION['id']) as $a) {
    $actionsParObservation[$a['id_observation']][] = $a;
}

// Résumé des filtres choisis, écrit en haut du rapport
$filtres = $recherche !== '' ? ['mot-clé « ' . $recherche . ' »'] : [];
foreach ((new ParcelleC())->listeParcelles($_SESSION['id']) as $p) {
    if ($p['id_parcelle'] == $filtreParcelle) {
        $filtres[] = 'parcelle ' . $p['nom'];
    }
}
if ($filtreType !== '') {
    $filtres[] = 'type ' . $filtreType;
}
if ($filtreGravite !== '') {
    $filtres[] = 'gravité ' . $filtreGravite;
}
if ($filtreEtat !== '') {
    $filtres[] = 'état ' . $filtreEtat;
}
$etats = array_count_values(array_map(['ObservationC', 'etat'], $liste));
$e = fn($texte) => htmlspecialchars((string) $texte);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Le titre devient le nom proposé pour le fichier PDF -->
    <title>Journal de bord - <?= $e($_SESSION['prenom'] . ' ' . $_SESSION['nom']) ?> - <?= date('Y-m-d') ?></title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body class="rapport">
<div class="rapport-boutons">
    <button type="button" class="bouton" onclick="window.print()"><?= icone('pdf') ?> Enregistrer en PDF</button>
    <a class="bouton bouton-clair" href="journal.php?<?= $e(http_build_query($_GET)) ?>">Retour au journal</a>
    <p>Dans la fenêtre d'impression, choisissez la destination « Enregistrer au format PDF ».</p>
</div>

<main class="rapport-page">
    <header class="rapport-entete">
        <img src="../assets/logo-icone.png" alt="">
        <div>
            <h1>Journal de bord</h1>
            <p><?= $e($_SESSION['prenom'] . ' ' . $_SESSION['nom']) ?> · exporté le <?= date('d/m/Y à H:i') ?>
                · <?= $filtres ? $e(implode(', ', $filtres)) : 'toutes les observations' ?></p>
        </div>
    </header>

    <p class="rapport-resume">
        <strong><?= count($liste) ?></strong> observation(s) :
        <?= $etats['à traiter'] ?? 0 ?> à traiter, <?= $etats['en traitement'] ?? 0 ?> en traitement, <?= $etats['résolue'] ?? 0 ?> résolue(s).
    </p>

    <?php if (empty($liste)): ?>
        <p>Aucune observation pour ces filtres.</p>
    <?php endif; ?>

    <?php foreach ($liste as $o): ?>
        <section class="rapport-observation">
            <h2><?= $e($o['titre']) ?> <span>(<?= ObservationC::etat($o) ?>)</span></h2>
            <p class="muted"><?= date('d/m/Y', strtotime($o['date_observation'])) ?> · <?= $e($o['parcelle_nom']) ?>
                (<?= $e($o['exploitation_nom']) ?>) · <?= $e(ucfirst($o['type_observation'])) ?> · gravité <?= $e($o['gravite']) ?></p>
            <?php if ($o['photo']): ?>
                <img class="rapport-photo" src="<?= ObservationC::urlPhoto($o) ?>" alt="">
            <?php endif; ?>
            <p><?= nl2br($e($o['description'])) ?></p>

            <?php if (!empty($actionsParObservation[$o['id_observation']])): ?>
                <table>
                    <tr><th>Date</th><th>Action</th><th>Description</th><th>Statut</th></tr>
                    <?php foreach ($actionsParObservation[$o['id_observation']] as $a): ?>
                        <tr>
                            <td><?= date('d/m/Y', strtotime($a['date_action'])) ?></td>
                            <td><?= $e($a['nom_action']) ?></td>
                            <td><?= $e($a['description']) ?></td>
                            <td><?= ActionAgricoleC::enRetard($a) ? 'en retard' : $a['statut'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            <?php else: ?>
                <p class="muted">Aucune action enregistrée.</p>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>

    <footer class="rapport-pied">AgriTwin — jumeau numérique agricole · document généré le <?= date('d/m/Y') ?></footer>
</main>
</body>
</html>
