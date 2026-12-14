<?php
// READ (Front Office) : journal de bord — historique des observations de SES parcelles et des actions qui ont suivi
require_once '../../session.php';
require_once '../../Controller/ParcelleC.php';
require_once '../../Controller/ObservationC.php';
require_once '../../Controller/ActionAgricoleC.php';
exigerAgriculteur();

$oc = new ObservationC();
$filtreParcelle = (int) ($_GET['parcelle'] ?? 0);
$filtreType = $_GET['type'] ?? '';
$filtreGravite = $_GET['gravite'] ?? '';
$liste = $oc->listeObservations($_SESSION['id'], $filtreParcelle, $filtreType, $filtreGravite);
$parcelles = (new ParcelleC())->listeParcelles($_SESSION['id']);

// Actions de toutes SES observations, rangées par observation (une seule requête)
$actionsParObservation = [];
$aFaire = 0;
$enRetard = 0;
foreach ((new ActionAgricoleC())->listeActions($_SESSION['id']) as $a) {
    $actionsParObservation[$a['id_observation']][] = $a;
    if ($a['statut'] !== 'terminée') {
        $aFaire++;
    }
    if (ActionAgricoleC::enRetard($a)) {
        $enRetard++;
    }
}
$aTraiter = count(array_filter($liste, fn($o) => ObservationC::etat($o) === 'à traiter'));

// Regroupement par mois pour l'historique
$mois = ['01' => 'janvier', '02' => 'février', '03' => 'mars', '04' => 'avril', '05' => 'mai', '06' => 'juin', '07' => 'juillet',
         '08' => 'août', '09' => 'septembre', '10' => 'octobre', '11' => 'novembre', '12' => 'décembre'];
$parMois = [];
foreach ($liste as $o) {
    $parMois[$mois[substr($o['date_observation'], 5, 2)] . ' ' . substr($o['date_observation'], 0, 4)][] = $o;
}
$filtreActif = $filtreParcelle > 0 || $filtreType !== '' || $filtreGravite !== '';

$titre = 'Journal de bord';
$pageActive = 'journal';
require '../layout/front_haut.php';
?>
<section class="bandeau">
    <img class="bandeau-photo" src="../assets/images/tracteur.jpg" alt="">
    <?= videoFond('../assets/videos/tracteur.mp4', 'bandeau-photo') ?>
    <h1>Journal de bord</h1>
    <p>Notez ce que vous observez sur vos parcelles (maladie, sécheresse, ravageurs…) et suivez les actions que vous avez décidées.</p>
</section>

<div class="stats">
    <div class="stat"><div class="stat-icone"><?= icone('observation') ?></div>
        <div><strong><?= count($liste) ?></strong><span>Observations<?= $filtreActif ? ' trouvées' : '' ?></span></div></div>
    <div class="stat"><div class="stat-icone"><?= icone('chercher') ?></div>
        <div><strong><?= $aTraiter ?></strong><span>À traiter (sans action)</span></div></div>
    <div class="stat"><div class="stat-icone"><?= icone('calendrier') ?></div>
        <div><strong><?= $aFaire ?></strong><span>Actions à faire<?= $enRetard ? ' · ' . $enRetard . ' en retard' : '' ?></span></div></div>
</div>

<div class="entete-section">
    <div>
        <h2>Historique</h2>
        <p>Du plus récent au plus ancien. Une observation est « résolue » quand toutes ses actions sont terminées.</p>
    </div>
    <div class="boutons-entete">
        <!-- Bonus : le rapport reprend les filtres choisis ci-dessous -->
        <a class="bouton bouton-clair" href="journalPdf.php?<?= htmlspecialchars(http_build_query($_GET)) ?>" target="_blank"><?= icone('pdf') ?> Exporter en PDF</a>
        <a class="bouton" href="formObservation.php<?= $filtreParcelle > 0 ? '?parcelle=' . $filtreParcelle : '' ?>"><?= icone('ajouter') ?> Nouvelle observation</a>
    </div>
</div>

<form class="filtres" method="GET">
    <select name="parcelle">
        <option value="0">Toutes mes parcelles</option>
        <?php foreach ($parcelles as $p): ?>
            <option value="<?= $p['id_parcelle'] ?>" <?= $p['id_parcelle'] == $filtreParcelle ? 'selected' : '' ?>><?= htmlspecialchars($p['nom']) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="type">
        <option value="">Tous les types</option>
        <?php foreach (ObservationC::TYPES as $t): ?>
            <option value="<?= htmlspecialchars($t) ?>" <?= $t === $filtreType ? 'selected' : '' ?>><?= ucfirst(htmlspecialchars($t)) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="gravite">
        <option value="">Toutes les gravités</option>
        <?php foreach (ObservationC::GRAVITES as $g): ?>
            <option value="<?= htmlspecialchars($g) ?>" <?= $g === $filtreGravite ? 'selected' : '' ?>><?= ucfirst(htmlspecialchars($g)) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit">Filtrer</button>
    <?php if ($filtreActif): ?><a class="action" href="journal.php">Effacer</a><?php endif; ?>
</form>

<?php if (empty($liste)): ?>
    <p class="carte vide">Aucune observation. Notez la première avec « Nouvelle observation ».</p>
<?php endif; ?>

<?php foreach ($parMois as $nomMois => $observations): ?>
    <h3 class="titre-mois"><?= icone('calendrier') ?> <?= ucfirst($nomMois) ?></h3>
    <div class="chronologie">
    <?php foreach ($observations as $o): $etat = ObservationC::etat($o); ?>
        <article class="entree-journal">
            <img class="entree-photo" src="<?= ObservationC::urlPhoto($o) ?>" alt="">
            <div class="entree-corps">
                <div class="entree-titre">
                    <h3><a href="observation.php?id=<?= $o['id_observation'] ?>"><?= htmlspecialchars($o['titre']) ?></a></h3>
                    <span class="badge <?= ObservationC::classeEtat($etat) ?>"><?= $etat ?></span>
                </div>
                <p class="muted"><?= date('d/m/Y', strtotime($o['date_observation'])) ?> · <?= htmlspecialchars($o['parcelle_nom']) ?>
                    · <?= ucfirst(htmlspecialchars($o['type_observation'])) ?>
                    · <span class="badge <?= ObservationC::classeGravite($o['gravite']) ?>">gravité <?= $o['gravite'] ?></span></p>
                <p><?= htmlspecialchars(mb_strimwidth($o['description'], 0, 180, '…')) ?></p>
                <?php if (!empty($actionsParObservation[$o['id_observation']])): ?>
                    <ul class="liste-actions">
                        <?php foreach ($actionsParObservation[$o['id_observation']] as $a): ?>
                            <li><?= icone($a['statut'] === 'terminée' ? 'action' : 'calendrier') ?>
                                <strong><?= htmlspecialchars($a['nom_action']) ?></strong>
                                <span class="muted"><?= date('d/m/Y', strtotime($a['date_action'])) ?></span>
                                <span class="badge <?= ActionAgricoleC::classeStatut($a) ?>"><?= ActionAgricoleC::enRetard($a) ? 'en retard' : $a['statut'] ?></span></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
                <div class="entree-pied">
                    <a class="action" href="observation.php?id=<?= $o['id_observation'] ?>"><?= icone('voir') ?> Détail</a>
                    <a class="action" href="formAction.php?observation=<?= $o['id_observation'] ?>"><?= icone('ajouter') ?> Ajouter une action</a>
                </div>
            </div>
        </article>
    <?php endforeach; ?>
    </div>
<?php endforeach; ?>
<?php require '../layout/bas.php'; ?>
