<?php
// READ (Back Office) : tous les résultats de simulation (JOIN simulation, parcelle, exploitation, utilisateur, culture)

// Charge la session et les fonctions nécessaires.
require_once '../../session.php';

// Charge le contrôleur qui gère les résultats de simulation.
require_once '../../Controller/ResultatSimulationC.php';

// Vérifie que l'utilisateur connecté est administrateur.
exigerAdmin();

// Crée un objet du contrôleur des résultats.
$rc = new ResultatSimulationC();

// Récupère le filtre de simulation depuis l'URL.
// Si aucun filtre n'est fourni, sa valeur est 0.
$filtreSimulation = (int) ($_GET['simulation'] ?? 0);

// Récupère le niveau de risque choisi dans le filtre.
$filtreRisque = $_GET['risque'] ?? '';

// Récupère la liste des résultats avec les filtres sélectionnés.
// null signifie ici qu'aucun propriétaire particulier n'est imposé.
$liste = $rc->listeResultats(null, $filtreSimulation, $filtreRisque);

// Indicateurs : marge moyenne, meilleur résultat, nombre de résultats retenus.

// Initialise la marge moyenne à 0.
$margeMoyenne = 0;

// Initialise le meilleur résultat à null.
$meilleur = null;

// Initialise le nombre de résultats retenus à 0.
$retenus = 0;

// Parcourt tous les résultats récupérés depuis le contrôleur.
foreach ($liste as $r) {

    // Ajoute la marge du résultat actuel pour calculer ensuite la moyenne.
    $margeMoyenne += $r['marge'];

    // Vérifie si ce résultat possède une marge supérieure au meilleur résultat actuel.
    if ($meilleur === null || $r['marge'] > $meilleur['marge']) {
        // Si oui, ce résultat devient le meilleur.
        $meilleur = $r;
    }

    // Ajoute la valeur du champ retenu au compteur.
    // Le compteur représente le nombre de résultats retenus.
    $retenus += $r['retenu'];
}

// Calcule la marge moyenne.
// Si la liste est vide, on garde 0 pour éviter une division par zéro.
$margeMoyenne = count($liste) > 0 ? $margeMoyenne / count($liste) : 0;

// Définit le titre de la page.
$titre = 'Résultats de simulation';

// Indique que la rubrique active du menu est celle des résultats.
$pageActive = 'resultats';

// Charge la partie supérieure du layout Back Office.
require '../layout/back_haut.php';
?>

<!-- En-tête de la section des résultats -->
<div class="entete-section">
    <div>
        <h2>Résultats de simulation</h2>
        <p>Chaque calcul d'une simulation est conservé. Une simulation garde toujours au moins un résultat.</p>
    </div>
</div>

<!-- Affiche les indicateurs statistiques calculés à partir de la liste -->
<div class="stats">

    <!-- Nombre total de résultats -->
    <div class="stat"><div class="stat-icone"><?= icone('graphique') ?></div>
        <div><strong><?= count($liste) ?></strong><span>Résultats</span></div></div>

    <!-- Marge moyenne de tous les résultats -->
    <div class="stat"><div class="stat-icone"><?= icone('argent') ?></div>
        <div><strong><?= number_format($margeMoyenne, 0, ',', ' ') ?> DT</strong><span>Marge moyenne</span></div></div>

    <!-- Nombre de résultats marqués comme retenus -->
    <div class="stat"><div class="stat-icone"><?= icone('etoile') ?></div>
        <div><strong><?= $retenus ?></strong><span>Résultats retenus</span></div></div>
</div>

<!-- Formulaire de filtrage des résultats avec la méthode GET -->
<form class="filtres" method="GET">

    <!-- Permet de filtrer les résultats selon leur niveau de risque -->
    <select name="risque">
        <option value="">Tous les niveaux de risque</option>

        <!-- Parcourt les trois niveaux de risque possibles -->
        <?php foreach (['faible', 'moyen', 'élevé'] as $niveau): ?>

            <!-- Garde sélectionné le niveau déjà choisi par l'utilisateur -->
            <option value="<?= $niveau ?>" <?= $niveau === $filtreRisque ? 'selected' : '' ?>>Risque <?= $niveau ?></option>
        <?php endforeach; ?>
    </select>

    <!-- Conserve le filtre de simulation si un identifiant de simulation est présent -->
    <?php if ($filtreSimulation > 0): ?><input type="hidden" name="simulation" value="<?= $filtreSimulation ?>"><?php endif; ?>

    <!-- Envoie le formulaire pour appliquer les filtres -->
    <button type="submit">Filtrer</button>

    <!-- Affiche le lien pour supprimer les filtres lorsqu'au moins un filtre est actif -->
    <?php if ($filtreSimulation > 0 || $filtreRisque !== ''): ?><a class="action" href="listeResultats.php">Effacer</a><?php endif; ?>
</form>

<!-- Conteneur du tableau des résultats -->
<div class="tableau">
<table>
    <!-- En-têtes des colonnes du tableau -->
    <tr><th>Calcul</th><th>Simulation</th><th>Propriétaire</th><th>Rendement</th><th>Marge</th><th>Risque</th><th>Actions</th></tr>

    <!-- Vérifie si aucun résultat n'a été trouvé -->
    <?php if (empty($liste)): ?>
        <tr><td colspan="7" class="vide">Aucun résultat.</td></tr>
    <?php endif; ?>

    <!-- Parcourt chaque résultat pour afficher ses informations dans une ligne -->
    <?php foreach ($liste as $r): ?>
        <tr>

            <!-- Affiche la date et l'heure du calcul.
                 Si le résultat est retenu, affiche également son badge. -->
            <td class="nowrap"><?= date('d/m/Y H:i', strtotime($r['date_calcul'])) ?>
                <?php if ($r['retenu']): ?><span class="badge badge-admin">retenu</span><?php endif; ?></td>

            <!-- Affiche l'image de la culture, le nom de la simulation et ses paramètres -->
            <td><img class="vignette" src="<?= imageCulture($r['culture_nom']) ?>" alt=""><strong><?= htmlspecialchars($r['simulation_nom']) ?></strong>
                <span class="sous-texte"><?= htmlspecialchars($r['parametres']) ?></span></td>

            <!-- Affiche le nom du propriétaire et celui de sa parcelle -->
            <td><?= htmlspecialchars($r['proprietaire_prenom'] . ' ' . $r['proprietaire_nom']) ?>
                <span class="sous-texte"><?= htmlspecialchars($r['parcelle_nom']) ?></span></td>

            <!-- Affiche le rendement avec deux chiffres après la virgule -->
            <td class="nowrap"><?= number_format($r['rendement'], 2, ',', ' ') ?> t/ha</td>

            <!-- Affiche la marge en DT.
                 La classe CSS change selon que la marge est négative ou positive. -->
            <td class="nowrap <?= $r['marge'] < 0 ? 'negatif' : 'positif' ?>"><?= number_format($r['marge'], 0, ',', ' ') ?> DT</td>

            <!-- Affiche le niveau de risque avec la classe CSS correspondante -->
            <td><span class="badge <?= SimulationC::classeRisque($r['risque']) ?>"><?= $r['risque'] ?></span></td>

            <!-- Regroupe les actions possibles sur chaque résultat -->
            <td>

                <!-- Redirige vers le formulaire pour annoter le résultat (commentaire et statut retenu) -->
                <a class="action" href="formResultat.php?id=<?= $r['id_resultat'] ?>"><?= icone('modifier') ?> Annoter</a>

                <!-- Formulaire de suppression du résultat -->
                <form method="POST" action="supprimerResultat.php" class="en-ligne" onsubmit="return confirm('Supprimer ce résultat ?')">

                    <!-- Ajoute le jeton CSRF pour sécuriser la suppression -->
                    <?= champCsrf() ?>

                    <!-- Transmet l'identifiant du résultat à supprimer -->
                    <input type="hidden" name="id" value="<?= $r['id_resultat'] ?>">

                    <!-- Bouton qui déclenche la suppression après confirmation -->
                    <button type="submit" class="action supprimer"><?= icone('supprimer') ?> Supprimer</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
</table>
</div>

<!-- Charge la partie inférieure du layout Back Office -->
<?php require '../layout/bas.php'; ?>