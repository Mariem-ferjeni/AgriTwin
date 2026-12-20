<?php
// READ (Front Office) : les simulations des parcelles de l'agriculteur connecté + choix pour la comparaison

// Chargement de la session et des contrôleurs nécessaires.
require_once '../../session.php';
require_once '../../Controller/SimulationC.php';
require_once '../../Controller/ParcelleC.php';
require_once '../../Controller/CultureC.php';
require_once '../../Controller/RechercheC.php';

// Cette page est accessible uniquement aux agriculteurs connectés.
exigerAgriculteur();

// Création du contrôleur des simulations.
$smc = new SimulationC();

// Récupération des filtres envoyés dans l'URL.
// Si aucun filtre n'est choisi, sa valeur est 0 (toutes les parcelles ou cultures).
$filtreParcelle = (int) ($_GET['parcelle'] ?? 0);
$filtreCulture = (int) ($_GET['culture'] ?? 0);

// Règle SI1 : seulement les simulations de SES parcelles
// On récupère les simulations de l'agriculteur connecté selon les filtres sélectionnés.
$liste = $smc->listeSimulations($_SESSION['id'], $filtreParcelle, $filtreCulture);

// Recherche par mot-clé dans les simulations trouvées.
$recherche = RechercheC::saisie();
$liste = RechercheC::filtrer($liste, ['nom', 'culture_nom', 'variete', 'parcelle_nom', 'exploitation_nom'], $recherche);

// Récupération des parcelles de l'agriculteur pour remplir le filtre.
$parcelles = (new ParcelleC())->listeParcelles($_SESSION['id']);

// Récupération de toutes les cultures disponibles pour remplir le filtre.
$cultures = (new CultureC())->listeCultures();

// Indicateurs de la page (calculés sur le DERNIER résultat de chaque simulation)

// Initialisation des indicateurs.
$meilleure = null; // Simulation qui possède la meilleure marge.
$eauTotale = 0;    // Somme de l'eau d'irrigation prévue.
$risquees = 0;     // Nombre de simulations avec un risque élevé.

// Parcours des simulations récupérées.
foreach ($liste as $s) {

    // Recherche de la simulation qui possède la marge la plus élevée.
    if ($meilleure === null || $s['marge'] > $meilleure['marge']) {
        $meilleure = $s;
    }

    // Addition de l'eau prévue pour toutes les simulations.
    $eauTotale += $s['eau_m3'];

    // Comptage des simulations dont le niveau de risque est élevé.
    if ($s['risque'] === 'élevé') {
        $risquees++;
    }
}

// Préparation des informations utilisées par le layout.
$titre = 'Mes simulations';
$pageActive = 'simulations';

// Inclusion de l'en-tête commun du Front Office.
require '../layout/front_haut.php';
?>

<!-- Bandeau de présentation de la page -->
<section class="bandeau">
    <img class="bandeau-photo" src="../assets/images/champ.jpg" alt="">
    <h1>Simulations</h1>
    <p>Testez une culture sur une parcelle avant de la planter : rendement, eau, coûts et marge selon la saison.</p>
</section>

<!-- Affichage des statistiques générales calculées précédemment -->
<div class="stats">

    <!-- Nombre total de simulations -->
    <div class="stat"><div class="stat-icone"><?= icone('simulation') ?></div>
        <div><strong><?= count($liste) ?></strong><span>Simulations</span></div></div>

    <!-- Meilleure marge parmi les simulations -->
    <div class="stat"><div class="stat-icone"><?= icone('argent') ?></div>
        <div><strong><?= $meilleure ? number_format($meilleure['marge'], 0, ',', ' ') . ' DT' : '—' ?></strong>
            <span>Meilleure marge<?= $meilleure ? ' · ' . htmlspecialchars($meilleure['culture_nom']) : '' ?></span></div></div>

    <!-- Quantité totale d'eau prévue -->
    <div class="stat"><div class="stat-icone"><?= icone('humidite') ?></div>
        <div><strong><?= number_format($eauTotale, 0, ',', ' ') ?> m³</strong><span>Eau d'irrigation prévue</span></div></div>

    <!-- Nombre de simulations présentant un risque élevé -->
    <div class="stat"><div class="stat-icone"><?= icone('scenario') ?></div>
        <div><strong><?= $risquees ?></strong><span>À risque élevé</span></div></div>
</div>

<!-- Titre de la section et bouton pour créer une nouvelle simulation -->
<div class="entete-section">
    <div>
        <h2>Mes simulations</h2>
        <p>Cochez 2 à 4 résultats puis cliquez sur « Comparer ».</p>
    </div>
    <a class="bouton" href="formSimulation.php"><?= icone('ajouter') ?> Nouvelle simulation</a>
</div>

<!-- Formulaire GET permettant de filtrer les simulations par parcelle et par culture -->
<form class="filtres" method="GET">

    <!-- Recherche par mot-clé -->
    <div class="champ-recherche">
        <?= icone('chercher') ?>
        <input type="text" name="recherche" value="<?= htmlspecialchars($recherche) ?>" maxlength="100" placeholder="Nom, culture, parcelle…">
    </div>

    <!-- Filtre par parcelle -->
    <select name="parcelle">
        <option value="0">Toutes les parcelles</option>
        <?php foreach ($parcelles as $p): ?>
            <!-- Chaque option représente une parcelle de l'agriculteur -->
            <option value="<?= $p['id_parcelle'] ?>" <?= $p['id_parcelle'] == $filtreParcelle ? 'selected' : '' ?>><?= htmlspecialchars($p['nom']) ?></option>
        <?php endforeach; ?>
    </select>

    <!-- Filtre par culture -->
    <select name="culture">
        <option value="0">Toutes les cultures</option>
        <?php foreach ($cultures as $c): ?>
            <!-- Chaque option représente une culture disponible -->
            <option value="<?= $c['id_culture'] ?>" <?= $c['id_culture'] == $filtreCulture ? 'selected' : '' ?>><?= htmlspecialchars($c['nom']) ?></option>
        <?php endforeach; ?>
    </select>

    <!-- Envoi des filtres -->
    <button type="submit">Filtrer</button>

    <!-- Affichage du lien pour réinitialiser les filtres -->
    <?php if ($filtreParcelle > 0 || $filtreCulture > 0 || $recherche !== ''): ?><a class="action" href="mesSimulations.php">Effacer</a><?php endif; ?>
</form>

<!-- Si aucune simulation ne correspond aux filtres -->
<?php if (empty($liste) && ($filtreParcelle > 0 || $filtreCulture > 0 || $recherche !== '')): ?>
    <p class="carte vide">Aucune simulation ne correspond à votre recherche.</p>
<?php elseif (empty($liste)): ?>
    <p class="carte vide">Aucune simulation. <a href="formSimulation.php">Lancez votre première simulation</a>.</p>
<?php else: ?>

<!-- Formulaire de comparaison : les cases à cocher des cartes y sont rattachées par l'attribut form="comparer" -->

<!-- Ce formulaire envoie les identifiants des résultats sélectionnés vers comparer.php -->
<!-- La fonction JavaScript validerComparaison() vérifie la sélection avant l'envoi -->
<form id="comparer" method="GET" action="comparer.php" class="barre-comparer" onsubmit="return validerComparaison(this)">
    <span><?= icone('graphique') ?> <b id="nb-coches">0</b> résultat(s) choisi(s)</span>
    <span class="erreur" id="erreur_comparer"></span>
    <button type="submit"><?= icone('graphique') ?> Comparer</button>
</form>

<!-- Affichage des simulations sous forme de cartes -->
<div class="grille-cartes">
    <?php foreach ($liste as $s): ?>
        <article class="carte-element">

            <!-- Partie supérieure de la carte : image de la culture et nombre de calculs -->
            <div class="carte-element-haut" style="background-image: url('<?= imageCulture($s['culture_nom']) ?>')">
                <span class="badge"><?= $s['nb_resultats'] ?> calcul(s)</span>

                <!-- On compare le DERNIER résultat de la simulation -->
                <!-- La case à cocher envoie l'ID du dernier résultat au formulaire comparer -->
                <label class="case-comparer" title="Ajouter le dernier résultat à la comparaison">
                    <input type="checkbox" name="ids[]" value="<?= $s['id_resultat'] ?>" form="comparer" onchange="compterCoches()"> Comparer
                </label>
            </div>

            <!-- Informations détaillées de la simulation -->
            <div class="carte-element-corps">
                <h3><?= htmlspecialchars($s['nom']) ?></h3>

                <ul class="infos">
                    <!-- Culture et variété choisies -->
                    <li><?= icone('culture') ?> <?= htmlspecialchars($s['culture_nom'] . ' (' . $s['variete'] . ')') ?></li>

                    <!-- Parcelle et superficie -->
                    <li><?= icone('parcelle') ?> <?= htmlspecialchars($s['parcelle_nom']) ?> · <?= number_format($s['superficie'], 2, ',', ' ') ?> ha</li>

                    <!-- Conditions climatiques et irrigation -->
                    <li><?= icone('pluie') ?> <?= $s['pluie_mm'] ?> mm · <?= number_format($s['temperature'], 1, ',', ' ') ?> °C · irrigation <?= $s['irrigation_mm'] ?> mm</li>
                </ul>

                <!-- Affichage des principaux résultats du dernier calcul -->
                <div class="chiffres">
                    <div><strong><?= number_format($s['rendement'], 1, ',', ' ') ?></strong><span>t/ha</span></div>
                    <div><strong><?= number_format($s['production'], 1, ',', ' ') ?></strong><span>tonnes</span></div>

                    <!-- La classe CSS change selon que la marge est positive ou négative -->
                    <div class="<?= $s['marge'] < 0 ? 'negatif' : 'positif' ?>"><strong><?= number_format($s['marge'], 0, ',', ' ') ?></strong><span>DT de marge</span></div>
                </div>

                <!-- Affichage du niveau de risque avec une classe CSS adaptée -->
                <span class="badge <?= SimulationC::classeRisque($s['risque']) ?>">Risque <?= $s['risque'] ?></span>
            </div>

            <!-- Actions disponibles pour chaque simulation -->
            <div class="carte-element-pied">

                <!-- Accès aux détails, résultats et visualisation 3D -->
                <a class="action" href="simulation.php?id=<?= $s['id_simulation'] ?>"><?= icone('voir') ?> Résultats et 3D</a>

                <!-- Accès au formulaire de modification des paramètres -->
                <a class="action" href="formSimulation.php?id=<?= $s['id_simulation'] ?>"><?= icone('modifier') ?> Modifier</a>

                <!-- Formulaire de suppression d'une simulation -->
                <form method="POST" action="supprimerSimulation.php" class="en-ligne" onsubmit="return confirm('Supprimer cette simulation et tous ses résultats ?')">

                    <!-- Jeton CSRF pour sécuriser la suppression -->
                    <?= champCsrf() ?>

                    <!-- Identifiant de la simulation à supprimer -->
                    <input type="hidden" name="id" value="<?= $s['id_simulation'] ?>">

                    <button type="submit" class="action supprimer" title="Supprimer"><?= icone('supprimer') ?></button>
                </form>
            </div>
        </article>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- Inclusion du pied de page commun -->
<?php require '../layout/bas.php'; ?>