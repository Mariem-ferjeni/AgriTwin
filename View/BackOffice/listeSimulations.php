<?php
// READ (Back Office) : toutes les simulations (JOIN parcelle, exploitation, propriétaire, culture, catégorie + dernier résultat)

// Charge la session et les fonctions nécessaires.
require_once '../../session.php';

// Charge le contrôleur qui gère les simulations.
require_once '../../Controller/SimulationC.php';

// Charge le contrôleur qui gère les cultures.
require_once '../../Controller/CultureC.php';

// Vérifie que l'utilisateur connecté est administrateur.
exigerAdmin();

// Crée un objet du contrôleur des simulations.
$smc = new SimulationC();

// Récupère le filtre de culture depuis l'URL.
// Si aucun filtre n'est fourni, la valeur est 0.
$filtreCulture = (int) ($_GET['culture'] ?? 0);

// Récupère toutes les simulations ou uniquement celles correspondant à la culture choisie.
// null signifie qu'aucun propriétaire particulier n'est imposé.
$liste = $smc->listeSimulations(null, 0, $filtreCulture);

// Récupère la liste des cultures pour remplir le menu de filtrage.
$cultures = (new CultureC())->listeCultures();

// Initialise les indicateurs statistiques.
$margeTotale = 0;
$eauTotale = 0;

// Parcourt toutes les simulations récupérées.
foreach ($liste as $s) {

    // Additionne les marges pour calculer la marge totale estimée.
    $margeTotale += $s['marge'];

    // Additionne les volumes d'eau pour calculer la consommation totale estimée.
    $eauTotale += $s['eau_m3'];
}

// Définit le titre de la page.
$titre = 'Simulations';

// Indique que la rubrique active du menu est celle des simulations.
$pageActive = 'simulations';

// Charge la partie supérieure du layout Back Office.
require '../layout/back_haut.php';
?>

<!-- En-tête de la section des simulations -->
<div class="entete-section">
    <div>
        <h2>Simulations agricoles</h2>
        <p>Toutes les simulations des agriculteurs, avec leur dernier résultat.</p>
    </div>

    <!-- Lien vers le formulaire permettant d'ajouter une nouvelle simulation -->
    <a class="bouton" href="formSimulation.php"><?= icone('ajouter') ?> Ajouter une simulation</a>
</div>

<!-- Affiche les indicateurs statistiques calculés à partir des simulations -->
<div class="stats">

    <!-- Nombre total de simulations affichées -->
    <div class="stat"><div class="stat-icone"><?= icone('simulation') ?></div>
        <div><strong><?= count($liste) ?></strong><span>Simulations</span></div></div>

    <!-- Somme des marges estimées de toutes les simulations -->
    <div class="stat"><div class="stat-icone"><?= icone('argent') ?></div>
        <div><strong><?= number_format($margeTotale, 0, ',', ' ') ?> DT</strong><span>Marge totale estimée</span></div></div>

    <!-- Somme des volumes d'eau d'irrigation estimés -->
    <div class="stat"><div class="stat-icone"><?= icone('humidite') ?></div>
        <div><strong><?= number_format($eauTotale, 0, ',', ' ') ?> m³</strong><span>Eau d'irrigation</span></div></div>
</div>

<!-- Formulaire de filtrage des simulations avec la méthode GET -->
<form class="filtres" method="GET">

    <!-- Menu déroulant permettant de choisir une culture -->
    <select name="culture">
        <option value="0">Toutes les cultures</option>

        <!-- Parcourt la liste des cultures récupérées depuis le contrôleur -->
        <?php foreach ($cultures as $c): ?>

            <!-- Affiche chaque culture et conserve la sélection actuelle -->
            <option value="<?= $c['id_culture'] ?>" <?= $c['id_culture'] == $filtreCulture ? 'selected' : '' ?>><?= htmlspecialchars($c['nom']) ?></option>
        <?php endforeach; ?>
    </select>

    <!-- Envoie le formulaire pour appliquer le filtre -->
    <button type="submit">Filtrer</button>

    <!-- Affiche le lien pour effacer le filtre s'il est actif -->
    <?php if ($filtreCulture > 0): ?><a class="action" href="listeSimulations.php">Effacer</a><?php endif; ?>
</form>

<!-- Conteneur du tableau des simulations -->
<div class="tableau">
<table>

    <!-- En-têtes des colonnes -->
    <tr><th>Simulation</th><th>Parcelle / propriétaire</th><th>Paramètres</th><th>Rendement</th><th>Marge</th><th>Risque</th><th>Actions</th></tr>

    <!-- Vérifie si aucune simulation n'a été trouvée -->
    <?php if (empty($liste)): ?>
        <tr><td colspan="7" class="vide">Aucune simulation.</td></tr>
    <?php endif; ?>

    <!-- Parcourt chaque simulation pour afficher ses informations -->
    <?php foreach ($liste as $s): ?>
        <tr>

            <!-- Affiche l'image de la culture, le nom de la simulation et sa superficie -->
            <td><img class="vignette" src="<?= imageCulture($s['culture_nom']) ?>" alt=""><strong><?= htmlspecialchars($s['nom']) ?></strong>
                <span class="sous-texte"><?= htmlspecialchars($s['culture_nom']) ?> · <?= number_format($s['superficie'], 2, ',', ' ') ?> ha</span></td>

            <!-- Affiche le nom de la parcelle, de l'exploitation et du propriétaire -->
            <td><?= htmlspecialchars($s['parcelle_nom']) ?>
                <span class="sous-texte"><?= htmlspecialchars($s['exploitation_nom'] . ' · ' . $s['proprietaire_prenom'] . ' ' . $s['proprietaire_nom']) ?></span></td>

            <!-- Affiche les paramètres principaux utilisés dans la simulation -->
            <td><small><?= $s['pluie_mm'] ?> mm · <?= number_format($s['temperature'], 1, ',', ' ') ?> °C<br>irrig. <?= $s['irrigation_mm'] ?> mm</small>

                <!-- Lien vers la liste des résultats liés à cette simulation.
                     L'identifiant de la simulation est transmis dans l'URL. -->
                <a class="sous-texte" href="listeResultats.php?simulation=<?= $s['id_simulation'] ?>"><?= $s['nb_resultats'] ?> résultat(s)</a></td>

            <!-- Affiche le rendement du dernier résultat disponible -->
            <td class="nowrap"><?= number_format($s['rendement'], 2, ',', ' ') ?> t/ha</td>

            <!-- Affiche la marge avec une classe CSS selon son signe -->
            <td class="nowrap <?= $s['marge'] < 0 ? 'negatif' : 'positif' ?>"><?= number_format($s['marge'], 0, ',', ' ') ?> DT</td>

            <!-- Affiche le niveau de risque avec sa classe CSS correspondante -->
            <td><span class="badge <?= SimulationC::classeRisque($s['risque']) ?>"><?= $s['risque'] ?></span></td>

            <!-- Regroupe les actions possibles sur la simulation -->
            <td>

                <!-- Redirige vers le formulaire de modification de cette simulation -->
                <a class="action" href="formSimulation.php?id=<?= $s['id_simulation'] ?>"><?= icone('modifier') ?> Modifier</a>

                <!-- Formulaire de suppression de la simulation -->
                <form method="POST" action="supprimerSimulation.php" class="en-ligne" onsubmit="return confirm('Supprimer cette simulation et ses résultats ?')">

                    <!-- Ajoute le jeton CSRF pour sécuriser la suppression -->
                    <?= champCsrf() ?>

                    <!-- Transmet l'identifiant de la simulation à supprimer -->
                    <input type="hidden" name="id" value="<?= $s['id_simulation'] ?>">

                    <!-- Bouton de suppression avec demande de confirmation -->
                    <button type="submit" class="action supprimer"><?= icone('supprimer') ?> Supprimer</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
</table>
</div>

<!-- Charge la partie inférieure du layout Back Office -->
<?php require '../layout/bas.php'; ?>