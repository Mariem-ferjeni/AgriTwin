<?php
// Bonus Module 4 : calendrier agricole de l'agriculteur connecté (plantations et récoltes prévues, mois par mois)
require_once '../../session.php';
require_once '../../Controller/PlantationC.php';
require_once '../../Controller/CultureC.php';
exigerAgriculteur();

// Mois affiché : ?mois=2026-12 (par défaut, le mois actuel)
$debut = DateTime::createFromFormat('!Y-m', $_GET['mois'] ?? '') ?: new DateTime(date('Y-m-01'));
$mois = $debut->format('Y-m');
$precedent = (clone $debut)->modify('-1 month')->format('Y-m');
$suivant = (clone $debut)->modify('+1 month')->format('Y-m');

$plc = new PlantationC();
$evenements = $plc->evenementsDuMois($_SESSION['id'], $mois);      // seulement SES plantations
$recoltes = $plc->prochainesRecoltes($_SESSION['id']);

// Cultures du catalogue à planter pendant la saison du mois affiché
$saison = PlantationC::saisonDuMois((int) $debut->format('n'));
$cc = new CultureC();
$aPlanter = array_merge($cc->listeCultures('', 0, $saison), $cc->listeCultures('', 0, "toute l'année"));

$nomsMois = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
$decalage = (int) $debut->format('N') - 1;      // cases vides avant le 1er (lundi = 1)
$nbJours = (int) $debut->format('t');

$titre = 'Calendrier agricole';
$pageActive = 'plantations';
require '../layout/front_haut.php';
?>
<a class="action" href="mesPlantations.php"><?= icone('retour') ?> Mes plantations</a>
<div class="entete-section">
    <div>
        <h1><?= icone('calendrier') ?> Calendrier agricole</h1>
        <p><span class="cal-evenement plantation">Plantation</span> <span class="cal-evenement recolte">Récolte prévue</span>
            (date de plantation + durée du cycle de la culture)</p>
    </div>
    <div class="actions-page">
        <a class="bouton bouton-clair" href="calendrier.php?mois=<?= $precedent ?>">‹ Mois précédent</a>
        <a class="bouton bouton-clair" href="calendrier.php?mois=<?= $suivant ?>">Mois suivant ›</a>
    </div>
</div>

<div class="carte espace-bas">
    <h2><?= ucfirst($nomsMois[$debut->format('n') - 1]) . ' ' . $debut->format('Y') ?></h2>
    <div class="calendrier">
        <?php foreach (['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'] as $j): ?>
            <div class="cal-entete"><?= $j ?></div>
        <?php endforeach; ?>
        <?php for ($i = 0; $i < $decalage; $i++): ?>
            <div class="cal-vide"></div>
        <?php endfor; ?>
        <?php for ($jour = 1; $jour <= $nbJours; $jour++): $date = $mois . '-' . sprintf('%02d', $jour); ?>
            <div class="cal-jour<?= $date === date('Y-m-d') ? ' aujourdhui' : '' ?><?= isset($evenements[$jour]) ? ' occupe' : '' ?>">
                <span class="cal-numero"><?= $jour ?></span>
                <?php foreach ($evenements[$jour] ?? [] as $ev): ?>
                    <span class="cal-evenement <?= $ev['type'] ?>"><?= htmlspecialchars($ev['culture']) ?>
                        <small><?= htmlspecialchars($ev['parcelle']) ?></small></span>
                <?php endforeach; ?>
            </div>
        <?php endfor; ?>
    </div>
    <?php if (empty($evenements)): ?>
        <p class="muted">Aucune plantation ni récolte ce mois-ci.</p>
    <?php endif; ?>
</div>

<div class="grille-2 espace-bas">
    <div class="carte">
        <h3><?= icone('culture') ?> Prochaines récoltes</h3>
        <?php if (empty($recoltes)): ?>
            <p class="muted">Aucune récolte prévue.</p>
        <?php endif; ?>
        <ul class="infos">
            <?php foreach ($recoltes as $r): ?>
                <li><strong><?= date('d/m/Y', strtotime($r['date_recolte'])) ?></strong>
                    — <?= htmlspecialchars($r['culture_nom'] . ' (' . $r['parcelle_nom'] . ')') ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <div class="carte">
        <h3><?= icone('semence') ?> À planter en <?= $saison ?></h3>
        <ul class="infos">
            <?php foreach ($aPlanter as $c): ?>
                <li><a href="formPlantation.php?culture=<?= $c['id_culture'] ?>"><?= htmlspecialchars($c['nom'] . ' ' . $c['variete']) ?></a>
                    <small class="muted">· <?= htmlspecialchars($c['saison']) ?></small></li>
            <?php endforeach; ?>
        </ul>
    </div>
</div>
<?php require '../layout/bas.php'; ?>
