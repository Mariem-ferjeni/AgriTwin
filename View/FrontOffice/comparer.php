<?php
// READ (Front Office) : comparaison de 2 à 4 résultats côte à côte (règle R5)

// Charge la session et les fonctions de sécurité.
require_once '../../session.php';

// Charge le contrôleur qui gère les résultats de simulation.
require_once '../../Controller/ResultatSimulationC.php';

// Vérifie que l'utilisateur connecté est un agriculteur.
exigerAgriculteur();

// Crée un objet du contrôleur des résultats.
$rc = new ResultatSimulationC();

// Récupère les identifiants des résultats transmis dans l'URL.
// Vérifie que le paramètre ids existe et qu'il contient un tableau.
$ids = isset($_GET['ids']) && is_array($_GET['ids']) ? $_GET['ids'] : [];

// Récupère uniquement les résultats appartenant à l'agriculteur connecté.
// Les identifiants des résultats appartenant à d'autres agriculteurs sont ignorés.
$liste = $rc->resultatsAComparer($ids, $_SESSION['id']);

// Vérifie que le nombre de résultats sélectionnés est compris entre 2 et 4.
if (count($liste) < 2 || count($liste) > 4) {

    // Affiche un message d'erreur si le nombre de résultats n'est pas valide.
    message('Choisissez entre 2 et 4 de vos résultats pour les comparer.', 'erreur');

    // Redirige l'agriculteur vers la liste de ses simulations.
    header('Location: mesSimulations.php');
    exit;
}

// Les totaux dépendent de la surface simulée : pour comparer équitablement, on ajoute des valeurs par hectare.
// La surface est celle enregistrée avec le résultat (la simulation a pu être modifiée depuis).
foreach ($liste as $i => $s) {
    $surface = SimulationC::lireParametres($s['parametres'])['superficie'];
    $surface = $surface > 0 ? $surface : 1;                  // évite une division par zéro
    $liste[$i]['marge_ha']  = $s['marge'] / $surface;
    $liste[$i]['revenu_ha'] = $s['revenu'] / $surface;
    $liste[$i]['cout_ha']   = $s['cout'] / $surface;
    $liste[$i]['eau_ha']    = $s['eau_m3'] / $surface;

    // Numéro et couleur du résultat : les mêmes dans le tableau et dans tous les graphiques (classes serie-1 à serie-4)
    $liste[$i]['numero'] = $i + 1;
}

// Indicateurs comparés : [libellé, colonne, unité, décimales, meilleur = 'max' ou 'min']
// Ce tableau définit les données à comparer et le sens de la meilleure valeur.
// 'max' signifie que la valeur la plus élevée est meilleure.
// 'min' signifie que la valeur la plus faible est meilleure.
$indicateurs = [
    ['Rendement',            'rendement',  't/ha', 2, 'max'],
    ['Production',           'production', 't',    1, 'max'],
    ["Eau d'irrigation",     'eau_m3',     'm³',   0, 'min'],
    ['Coût',                 'cout',       'DT',   0, 'min'],
    ['Revenu',               'revenu',     'DT',   0, 'max'],
    ['Marge',                'marge',      'DT',   0, 'max'],
    ['Marge par hectare',    'marge_ha',   'DT/ha', 0, 'max'],
    ['Eau par hectare',      'eau_ha',     'm³/ha', 0, 'min'],
];

// Associe une valeur numérique à chaque niveau de risque.
// Plus le nombre est petit, plus le niveau de risque est faible.
$niveauRisque = ['faible' => 1, 'moyen' => 2, 'élevé' => 3];

// Graphiques : [titre, icône, colonne, unité, décimales]. Une barre par résultat dans chaque graphique.
$graphiques = [
    ['Marge par hectare', 'argent',   'marge_ha',  'DT/ha', 0],
    ['Rendement',         'culture',  'rendement', 't/ha',  2],
    ['Eau par hectare',   'humidite', 'eau_ha',    'm³/ha', 0],
];

// Plus grande valeur d'une colonne (en valeur absolue) : elle correspond à une barre de 100 %.
// La valeur minimale 0.01 évite une division par zéro.
$maximum = fn($colonne) => max(0.01, ...array_map(fn($s) => abs($s[$colonne]), $liste));

// Échelle commune au revenu et au coût, pour pouvoir comparer leurs barres.
$maxFinance = max($maximum('revenu_ha'), $maximum('cout_ha'));

// Conclusion : noms des résultats qui ont la valeur donnée (il peut y avoir des ex æquo).
$nomsAvec = fn($colonne, $valeur) => implode(', ', array_map(
    fn($s) => $s['numero'] . '. ' . $s['simulation_nom'],
    array_filter($liste, fn($s) => $s[$colonne] == $valeur)));
$meilleureMarge = max(array_column($liste, 'marge_ha'));
$moinsEau = min(array_column($liste, 'eau_ha'));

// Définit le titre de la page.
$titre = 'Comparer des résultats';

// Indique que la rubrique active du menu est celle des simulations.
$pageActive = 'simulations';

// Charge la partie supérieure du layout Front Office.
require '../layout/front_haut.php';
?>

<!-- Lien permettant de retourner vers la liste des simulations de l'agriculteur -->
<a class="action" href="mesSimulations.php"><?= icone('retour') ?> Mes simulations</a>

<!-- En-tête de la section de comparaison -->
<div class="entete-section">
    <div>
        <!-- Affiche le nombre de résultats comparés -->
        <h2>Comparaison de <?= count($liste) ?> résultats</h2>
        <p>La meilleure valeur de chaque ligne est mise en vert.</p>
    </div>
</div>

<!-- Tableau qui compare les informations des résultats côte à côte -->
<div class="tableau">
<table class="table-comparer">
    <tr>
        <!-- Première colonne : nom de l'indicateur -->
        <th>Indicateur</th>

        <!-- Crée une colonne pour chaque résultat sélectionné -->
        <?php foreach ($liste as $s): ?>
            <th>
                <!-- Affiche l'image de la culture et le nom de la simulation -->
                <img class="vignette" src="<?= imageCulture($s['culture_nom']) ?>" alt="">
                <i class="serie serie-<?= $s['numero'] ?>"><?= $s['numero'] ?></i>
                <a href="simulation.php?id=<?= $s['id_simulation'] ?>"><?= htmlspecialchars($s['simulation_nom']) ?></a>

                <!-- Affiche la date et l'heure du calcul du résultat -->
                <span class="sous-texte">calcul du <?= date('d/m/Y H:i', strtotime($s['date_calcul'])) ?></span>
            </th>
        <?php endforeach; ?>
    </tr>

    <!-- Affiche la culture de chaque résultat -->
    <tr><td>Culture</td>
        <?php foreach ($liste as $s): ?><td><?= htmlspecialchars($s['culture_nom']) ?></td><?php endforeach; ?></tr>

    <!-- Affiche la parcelle associée à chaque résultat -->
    <tr><td>Parcelle</td>
        <?php foreach ($liste as $s): ?><td><?= htmlspecialchars($s['parcelle_nom']) ?></td><?php endforeach; ?></tr>

    <!-- Affiche les paramètres utilisés pour chaque calcul -->
    <tr><td>Paramètres</td>
        <?php foreach ($liste as $s): ?><td><small><?= htmlspecialchars($s['parametres']) ?></small></td><?php endforeach; ?></tr>

    <!-- Parcourt les indicateurs définis dans le tableau $indicateurs -->
    <?php foreach ($indicateurs as [$libelle, $col, $unite, $dec, $sens]):

        // Récupère les valeurs de l'indicateur actuel pour tous les résultats.
        $valeurs = array_column($liste, $col);

        // Détermine la meilleure valeur selon le sens défini :
        // maximum si le sens est 'max', minimum si le sens est 'min'.
        $meilleur = $sens === 'max' ? max($valeurs) : min($valeurs); ?>

        <!-- Affiche une ligne du tableau pour l'indicateur actuel -->
        <tr>
            <td><strong><?= $libelle ?></strong></td>

            <!-- Affiche la valeur de cet indicateur pour chaque résultat -->
            <?php foreach ($liste as $s): ?>

                <!-- Met en vert la cellule qui contient la meilleure valeur -->
                <td class="<?= $s[$col] == $meilleur ? 'meilleur' : '' ?>"><?= number_format($s[$col], $dec, ',', ' ') ?> <?= $unite ?></td>
            <?php endforeach; ?>
        </tr>
    <?php endforeach; ?>

    <!-- Compare les niveaux de risque des résultats -->
    <tr><td><strong>Risque</strong></td>

        <?php
        // Convertit les niveaux de risque en nombres et récupère le niveau le plus faible.
        // Si un niveau est inconnu, la valeur 3 (risque élevé) est utilisée.
        $risqueMin = min(array_map(fn($s) => $niveauRisque[$s['risque']] ?? 3, $liste));

        // Parcourt les résultats pour afficher leur niveau de risque.
        foreach ($liste as $s): ?>

            <!-- Met en vert le niveau de risque le plus faible -->
            <td class="<?= ($niveauRisque[$s['risque']] ?? 3) == $risqueMin ? 'meilleur' : '' ?>">
                <span class="badge <?= SimulationC::classeRisque($s['risque']) ?>"><?= $s['risque'] ?></span></td>
        <?php endforeach; ?>
    </tr>
</table>
</div>

<?php
// Bonus : prépare les données des parcelles comparées pour leur affichage côte à côte en 3D.

// Ajoute un champ 'titre' à chaque parcelle, correspondant au nom de sa simulation.
$parcelles3d = array_map(fn($r) => $r + ['titre' => $r['simulation_nom']], $liste);

// Intègre le composant partagé qui affiche les parcelles en 3D.
require '../partials/parcelle_3d.php';
?>

<!-- Graphiques de comparaison : chaque résultat garde son numéro et sa couleur -->
<div class="grille-2 grille-comparer">

    <!-- Parcourt les graphiques simples définis dans le tableau $graphiques -->
    <?php foreach ($graphiques as [$nom, $icone, $col, $unite, $dec]): $max = $maximum($col); ?>
    <section class="carte">
        <h2><?= icone($icone) ?> <?= $nom ?></h2>

        <?php foreach ($liste as $s): ?>
            <!-- Nom du résultat et valeur (en rouge si elle est négative) -->
            <div class="occupation-ligne">
                <span><i class="serie serie-<?= $s['numero'] ?>"><?= $s['numero'] ?></i> <?= htmlspecialchars($s['simulation_nom']) ?></span>
                <strong class="nowrap <?= $s[$col] < 0 ? 'negatif' : '' ?>"><?= number_format($s[$col], $dec, ',', ' ') ?> <?= $unite ?></strong>
            </div>

            <!-- Largeur de la barre = valeur / plus grande valeur x 100 -->
            <div class="progression"><span class="<?= $s[$col] < 0 ? 'serie-perte' : 'serie-' . $s['numero'] ?>" style="width: <?= round(abs($s[$col]) / $max * 100) ?>%"></span></div>
        <?php endforeach; ?>
    </section>
    <?php endforeach; ?>

    <!-- Revenu face au coût : deux barres par résultat, à la même échelle -->
    <section class="carte">
        <h2><?= icone('graphique') ?> Revenu et coût par hectare</h2>
        <?php foreach ($liste as $s): ?>
            <div class="duo-finance">
                <p><i class="serie serie-<?= $s['numero'] ?>"><?= $s['numero'] ?></i> <?= htmlspecialchars($s['simulation_nom']) ?></p>
                <?php foreach (['Revenu' => 'revenu', 'Coût' => 'cout'] as $libelle => $type): ?>
                    <div class="barre-finance">
                        <span><?= $libelle ?></span>
                        <div><i class="<?= $type ?>" style="width: <?= round($s[$type . '_ha'] / $maxFinance * 100) ?>%"></i></div>
                        <b><?= number_format($s[$type . '_ha'], 0, ',', ' ') ?> DT</b>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </section>
</div>

<!-- Conclusion : les points forts de la comparaison -->
<div class="carte">
    <h2><?= icone('etoile') ?> Conclusion</h2>
    <ul class="infos">
        <li><?= icone('argent') ?> <span><?= $meilleureMarge >= 0 ? 'Le plus rentable par hectare' : 'La perte la plus faible par hectare' ?> :
            <strong><?= htmlspecialchars($nomsAvec('marge_ha', $meilleureMarge)) ?></strong>
            (<?= number_format($meilleureMarge, 0, ',', ' ') ?> DT/ha)</span></li>
        <li><?= icone('humidite') ?> <span>Le plus économe en eau d'irrigation :
            <strong><?= htmlspecialchars($nomsAvec('eau_ha', $moinsEau)) ?></strong>
            (<?= number_format($moinsEau, 0, ',', ' ') ?> m³/ha)</span></li>
        <li><?= icone('scenario') ?> <span>Le risque le plus faible :
            <strong><?= htmlspecialchars(implode(', ', array_map(fn($s) => $s['numero'] . '. ' . $s['simulation_nom'],
                array_filter($liste, fn($s) => ($niveauRisque[$s['risque']] ?? 3) == $risqueMin)))) ?></strong>
            (<?= array_search($risqueMin, $niveauRisque) ?>)</span></li>
    </ul>
</div>

<!-- Charge la partie inférieure du layout Front Office -->
<?php require '../layout/bas.php'; ?>