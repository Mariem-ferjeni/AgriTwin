<?php
// READ (Front Office) : journal de bord — historique des observations de SES parcelles et des actions qui ont suivi
require_once '../../session.php';
require_once '../../Controller/ParcelleC.php';
require_once '../../Controller/ObservationC.php';
require_once '../../Controller/ActionAgricoleC.php';
require_once '../../Controller/RechercheC.php';
exigerAgriculteur();

$oc = new ObservationC();
$filtreParcelle = (int) ($_GET['parcelle'] ?? 0);
$filtreType = $_GET['type'] ?? '';
$filtreGravite = $_GET['gravite'] ?? '';
$filtreEtat = in_array($_GET['etat'] ?? '', ObservationC::ETATS, true) ? $_GET['etat'] : '';
$recherche = RechercheC::saisie();
$avantEtat = $oc->listeObservations($_SESSION['id'], $filtreParcelle, $filtreType, $filtreGravite);
$avantEtat = RechercheC::filtrer($avantEtat, ['titre', 'description', 'type_observation', 'parcelle_nom', 'exploitation_nom'], $recherche);
$liste = ObservationC::filtrerParEtat($avantEtat, $filtreEtat);
$parcelles = (new ParcelleC())->listeParcelles($_SESSION['id']);

// Actions de toutes SES observations, rangées par observation (une seule requête),
// et alertes du bloc « À suivre » : elles concernent toujours tout le journal, même si un filtre est actif
$actionsParObservation = [];
$alertes = [];
foreach ((new ActionAgricoleC())->listeActions($_SESSION['id']) as $a) {
    $actionsParObservation[$a['id_observation']][] = $a;
    $al = ActionAgricoleC::alerte($a);
    if ($al) {
        $alertes[] = $al + ['icone' => $al['niveau'] === 4 ? 'calendrier' : 'action', 'texte' => $a['nom_action'],
                            'detail' => $al['quand'] . ' · ' . $a['parcelle_nom'], 'id' => $a['id_observation']];
    }
}
foreach ($oc->listeObservations($_SESSION['id'], 0, '', 'élevée') as $o) {
    if (ObservationC::etat($o) === 'à traiter') {
        $alertes[] = ['niveau' => 2, 'type' => 'Gravité élevée sans action', 'icone' => 'observation', 'texte' => $o['titre'],
                      'detail' => 'observée le ' . date('d/m/Y', strtotime($o['date_observation'])) . ' · ' . $o['parcelle_nom'], 'id' => $o['id_observation']];
    }
}
usort($alertes, fn($x, $y) => $x['niveau'] <=> $y['niveau']);     // le plus urgent en premier

// Compteurs : ils suivent le mot-clé et les filtres parcelle, type et gravité. Cliquer sur une tuile choisit l'état.
$parEtat = array_count_values(array_map(['ObservationC', 'etat'], $avantEtat));
$parType = array_count_values(array_column($avantEtat, 'type_observation'));
arsort($parType);                                                 // le type le plus fréquent en premier
$filtres = array_filter(['recherche' => $recherche, 'parcelle' => $filtreParcelle, 'type' => $filtreType, 'gravite' => $filtreGravite]);
$lienEtat = fn($etat) => 'journal.php?' . htmlspecialchars(http_build_query($filtres + ($etat !== '' ? ['etat' => $etat] : []))) . '#historique';

// Regroupement par mois pour l'historique
$mois = ['01' => 'janvier', '02' => 'février', '03' => 'mars', '04' => 'avril', '05' => 'mai', '06' => 'juin', '07' => 'juillet',
         '08' => 'août', '09' => 'septembre', '10' => 'octobre', '11' => 'novembre', '12' => 'décembre'];
$parMois = [];
foreach ($liste as $o) {
    $parMois[$mois[substr($o['date_observation'], 5, 2)] . ' ' . substr($o['date_observation'], 0, 4)][] = $o;
}
$filtreActif = $recherche !== '' || $filtreParcelle > 0 || $filtreType !== '' || $filtreGravite !== '' || $filtreEtat !== '';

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

<!-- Compteurs : chaque tuile filtre l'historique -->
<div class="stats">
    <a class="stat stat-lien<?= $filtreEtat === '' ? ' stat-active' : '' ?>" href="<?= $lienEtat('') ?>"><div class="stat-icone"><?= icone('observation') ?></div>
        <div><strong><?= count($avantEtat) ?></strong><span>Observations<?= $filtres ? ' trouvées' : '' ?></span></div></a>
    <?php foreach (['à traiter' => ['chercher', 'À traiter (sans action)'], 'en traitement' => ['calendrier', 'En traitement'],
                    'résolue' => ['action', 'Résolues']] as $etat => [$icone, $texte]): ?>
    <a class="stat stat-lien<?= $filtreEtat === $etat ? ' stat-active' : '' ?>" href="<?= $lienEtat($etat) ?>"><div class="stat-icone"><?= icone($icone) ?></div>
        <div><strong><?= $parEtat[$etat] ?? 0 ?></strong><span><?= $texte ?></span></div></a>
    <?php endforeach; ?>
</div>

<!-- Alertes et graphique -->
<div class="grille-2">
    <section class="carte">
        <h2><?= icone('cloche') ?> À suivre <?php if ($alertes): ?><span class="badge badge-terre"><?= count($alertes) ?></span><?php endif; ?></h2>
        <?php if (empty($alertes)): ?>
            <p class="muted">Tout est à jour : aucun retard et aucune action dans les <?= ActionAgricoleC::JOURS_PROCHE ?> prochains jours.</p>
        <?php else: ?>
        <ul class="liste-alertes">
            <?php foreach ($alertes as $al): ?>
                <li><a class="alerte<?= $al['niveau'] <= 2 ? ' alerte-urgente' : '' ?>" href="observation.php?id=<?= $al['id'] ?>">
                    <?= icone($al['icone']) ?>
                    <span><strong><?= htmlspecialchars($al['texte']) ?></strong>
                        <small><?= $al['type'] ?> · <?= htmlspecialchars($al['detail']) ?></small></span>
                </a></li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
    </section>
    <section class="carte">
        <h2><?= icone('graphique') ?> Observations par type</h2>
        <?php if (empty($parType)): ?><p class="muted">Aucune observation à afficher.</p><?php endif; ?>
        <?php foreach ($parType as $type => $nb): ?>
            <div class="occupation-ligne"><span><?= ucfirst(htmlspecialchars($type)) ?></span><strong><?= $nb ?></strong></div>
            <div class="progression"><span style="width: <?= round($nb / max($parType) * 100) ?>%"></span></div>
        <?php endforeach; ?>
    </section>
</div>

<div class="entete-section" id="historique">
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
    <div class="champ-recherche">
        <?= icone('chercher') ?>
        <input type="text" name="recherche" value="<?= htmlspecialchars($recherche) ?>" maxlength="100" placeholder="Titre, description, parcelle…">
    </div>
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
    <select name="etat">
        <option value="">Tous les états</option>
        <?php foreach (ObservationC::ETATS as $et): ?>
            <option value="<?= $et ?>" <?= $et === $filtreEtat ? 'selected' : '' ?>><?= $et === 'à traiter' ? 'À traiter' : ucfirst($et) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit">Filtrer</button>
    <?php if ($filtreActif): ?><a class="action" href="journal.php">Effacer</a><?php endif; ?>
</form>

<?php if (empty($liste)): ?>
    <p class="carte vide"><?= $filtreActif ? 'Aucune observation ne correspond à ces filtres.' : 'Aucune observation. Notez la première avec « Nouvelle observation ».' ?></p>
<?php endif; ?>

<?php foreach ($parMois as $nomMois => $observations): ?>
    <h3 class="titre-mois"><?= icone('calendrier') ?> <?= ucfirst($nomMois) ?></h3>
    <div class="chronologie">
    <?php foreach ($observations as $o): $etat = ObservationC::etat($o); ?>
        <article class="entree-journal" id="observation-<?= $o['id_observation'] ?>">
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
                    <!-- Progression : actions terminées / nombre d'actions -->
                    <div class="occupation-ligne"><span>Suivi des actions</span>
                        <strong><?= $o['nb_terminees'] ?> terminée<?= $o['nb_terminees'] > 1 ? 's' : '' ?> sur <?= $o['nb_actions'] ?></strong></div>
                    <div class="progression"><span style="width: <?= ObservationC::progression($o) ?>%"></span></div>
                    <ul class="liste-actions">
                        <?php foreach ($actionsParObservation[$o['id_observation']] as $a): ?>
                            <li><?= icone($a['statut'] === 'terminée' ? 'action' : 'calendrier') ?>
                                <strong><?= htmlspecialchars($a['nom_action']) ?></strong>
                                <span class="muted"><?= date('d/m/Y', strtotime($a['date_action'])) ?></span>
                                <span class="badge <?= ActionAgricoleC::classeStatut($a) ?>"><?= ActionAgricoleC::enRetard($a) ? 'en retard' : $a['statut'] ?></span>
                                <?php if (ActionAgricoleC::peutTerminer($a)): ?>
                                    <form method="POST" action="statutAction.php" class="en-ligne">
                                        <?= champCsrf() ?>
                                        <input type="hidden" name="id" value="<?= $a['id_action'] ?>">
                                        <input type="hidden" name="journal" value="<?= htmlspecialchars(http_build_query($filtres + ($filtreEtat !== '' ? ['etat' => $filtreEtat] : []))) ?>">
                                        <button type="submit" class="action" title="Marquer comme terminée"><?= icone('action') ?> Terminer</button>
                                    </form>
                                <?php endif; ?></li>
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
