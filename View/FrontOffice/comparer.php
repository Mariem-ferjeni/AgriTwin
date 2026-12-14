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
];

// Associe une valeur numérique à chaque niveau de risque.
// Plus le nombre est petit, plus le niveau de risque est faible.
$niveauRisque = ['faible' => 1, 'moyen' => 2, 'élevé' => 3];

// Initialise le résultat le plus rentable avec le premier résultat de la liste.
$plusRentable = $liste[0];

// Initialise la marge maximale utilisée pour calculer la largeur des barres du graphique.
// La valeur minimale de 1 évite une division par zéro.
$maxMarge = 1;

// Parcourt les résultats sélectionnés.
foreach ($liste as $s) {

    // Vérifie si la marge du résultat actuel est supérieure à celle du plus rentable.
    if ($s['marge'] > $plusRentable['marge']) {

        // Si oui, ce résultat devient le plus rentable.
        $plusRentable = $s;
    }

    // Récupère la plus grande valeur absolue de marge.
    $maxMarge = max($maxMarge, abs($s['marge']));
}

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

<!-- Carte contenant le graphique des marges et la conclusion -->
<div class="carte">

    <!-- Titre de la section graphique -->
    <h2><?= icone('graphique') ?> Marge de chaque résultat</h2>

    <!-- Parcourt les résultats pour représenter leur marge sous forme de barre -->
    <?php foreach ($liste as $s): ?>

        <div class="barre-finance">

            <!-- Affiche le nom de la simulation et la date de son calcul -->
            <span><?= htmlspecialchars($s['simulation_nom']) ?> (<?= date('d/m H:i', strtotime($s['date_calcul'])) ?>)</span>

            <!-- Affiche une barre dont la largeur dépend de la marge en valeur absolue.
                 La classe CSS distingue une marge négative d'une marge positive. -->
            <div><i class="<?= $s['marge'] < 0 ? 'cout' : 'revenu' ?>" style="width: <?= round(abs($s['marge']) / $maxMarge * 100) ?>%"></i></div>

            <!-- Affiche la valeur de la marge avec une couleur selon son signe -->
            <b class="<?= $s['marge'] < 0 ? 'negatif' : 'positif' ?>"><?= number_format($s['marge'], 0, ',', ' ') ?> DT</b>
        </div>
    <?php endforeach; ?>

    <!-- Affiche une conclusion indiquant la simulation ayant la marge la plus élevée -->
    <p class="conclusion"><?= icone('culture') ?>
        Le plus rentable : <strong><?= htmlspecialchars($plusRentable['simulation_nom']) ?></strong>
        (<?= htmlspecialchars($plusRentable['culture_nom']) ?>, calcul du <?= date('d/m/Y', strtotime($plusRentable['date_calcul'])) ?>)
        avec <?= number_format($plusRentable['marge'], 0, ',', ' ') ?> DT de marge.</p>
</div>

<!-- Charge la partie inférieure du layout Front Office -->
<?php require '../layout/bas.php'; ?>