<?php
// READ (Front Office) : une simulation, son dernier résultat détaillé et l'historique de ses résultats

// Chargement de la session et des contrôleurs nécessaires.
require_once '../../session.php';
require_once '../../Controller/SimulationC.php';
require_once '../../Controller/ResultatSimulationC.php';

// Cette page est réservée aux agriculteurs connectés.
exigerAgriculteur();

// Création du contrôleur des simulations.
$smc = new SimulationC();

// Récupération de l'identifiant de la simulation depuis l'URL.
$id = (int) ($_GET['id'] ?? 0);

// Récupération de la simulation en vérifiant qu'elle appartient à l'agriculteur connecté.
$s = $smc->getSimulation($id, $_SESSION['id']);     // seulement SES simulations
if (!$s) {
    // Si la simulation n'existe pas ou n'appartient pas à l'agriculteur,
    // on affiche une erreur et on retourne à la liste des simulations.
    message('Simulation introuvable.', 'erreur');
    header('Location: mesSimulations.php');
    exit;
}

// Récupération de tous les résultats historiques de cette simulation.
// L'identifiant de l'agriculteur permet de limiter l'accès à ses propres résultats.
$historique = (new ResultatSimulationC())->listeResultats($_SESSION['id'], $id);

// Détail des facteurs du calcul (mêmes formules que pour le résultat enregistré)

// Recalcul des détails de la simulation pour expliquer les facteurs qui influencent le rendement.
$detail = SimulationC::calculerSimulation($s);

// Tableau contenant les facteurs du rendement : eau, température et engrais.
// Chaque facteur contient une valeur numérique et une explication destinée à l'affichage.
$facteurs = [
    'Eau'         => [$detail['facteur_eau'], $detail['eau_disponible'] . ' mm disponibles (pluie + irrigation) pour un besoin de ' . $detail['besoin_eau'] . ' mm'],
    'Température' => [$detail['facteur_temperature'], number_format($s['temperature'], 1, ',', ' ') . ' °C (idéal : 20 °C)'],
    'Engrais'     => [$detail['facteur_engrais'], $s['engrais_kg_ha'] . ' kg/ha (maximum utile : 200 kg/ha)'],
];

// Recherche de la plus grande valeur entre 1, le revenu et le coût.
// Cette valeur sert de référence pour calculer la largeur des barres financières.
$maxFinance = max(1, $s['revenu'], $s['cout']);

// Évolution de la marge par hectare : les 8 derniers calculs, du plus ancien au plus récent.
// La surface est celle enregistrée avec chaque résultat, car elle a pu changer d'un calcul à l'autre.
$evolution = array_slice($historique, 0, 8);
usort($evolution, fn($a, $b) => $a['id_resultat'] <=> $b['id_resultat']);
foreach ($evolution as $i => $r) {
    $evolution[$i]['marge_ha'] = $r['marge'] / max(0.01, SimulationC::lireParametres($r['parametres'])['superficie']);
}

// La plus grande marge (en valeur absolue) correspond au bâton le plus haut.
$maxEvolution = max(1, ...array_map(fn($r) => abs($r['marge_ha']), $evolution));

// Préparation des informations utilisées par le layout.
$titre = $s['nom'];
$pageActive = 'simulations';

// Inclusion de l'en-tête commun du Front Office.
require '../layout/front_haut.php';
?>

<!-- Lien pour revenir à la liste des simulations -->
<a class="action" href="mesSimulations.php"><?= icone('retour') ?> Mes simulations</a>

<!-- Bandeau présentant la simulation -->
<section class="bandeau">
    <img class="bandeau-photo" src="<?= imageCulture($s['culture_nom']) ?>" alt="">
    <h1><?= htmlspecialchars($s['nom']) ?></h1>
    <p><?= htmlspecialchars($s['culture_nom'] . ' (' . $s['variete'] . ')') ?> sur « <?= htmlspecialchars($s['parcelle_nom']) ?> »
        — <?= htmlspecialchars(SimulationC::resumeParametres($s)) ?><br>

        <!-- Affichage du niveau de risque avec une classe CSS adaptée -->
        <span class="badge <?= SimulationC::classeRisque($s['risque']) ?>">Risque <?= $s['risque'] ?></span>

        <!-- Date et heure du dernier calcul -->
        <small class="muted">dernier calcul le <?= date('d/m/Y à H:i', strtotime($s['date_calcul'])) ?></small></p>
</section>

<!-- Affichage des principaux indicateurs du dernier résultat -->
<div class="stats">

    <!-- Rendement estimé par hectare -->
    <div class="stat"><div class="stat-icone"><?= icone('culture') ?></div>
        <div><strong><?= number_format($s['rendement'], 2, ',', ' ') ?> t/ha</strong><span>Rendement estimé</span></div></div>

    <!-- Production totale calculée selon la superficie -->
    <div class="stat"><div class="stat-icone"><?= icone('sol') ?></div>
        <div><strong><?= number_format($s['production'], 1, ',', ' ') ?> t</strong><span>Production sur <?= number_format($s['superficie'], 2, ',', ' ') ?> ha</span></div></div>

    <!-- Quantité d'eau d'irrigation prévue -->
    <div class="stat"><div class="stat-icone"><?= icone('humidite') ?></div>
        <div><strong><?= number_format($s['eau_m3'], 0, ',', ' ') ?> m³</strong><span>Eau d'irrigation</span></div></div>

    <!-- Marge financière estimée -->
    <div class="stat"><div class="stat-icone"><?= icone('argent') ?></div>
        <div><strong><?= number_format($s['marge'], 0, ',', ' ') ?> DT</strong><span>Marge estimée</span></div></div>
</div>

<!-- Organisation des deux blocs principaux en deux colonnes -->
<div class="grille-2">

    <!-- Premier bloc : explication des facteurs qui influencent le rendement -->
    <div class="carte">
        <h2><?= icone('graphique') ?> Pourquoi ce rendement ?</h2>
        <p class="muted">Rendement de référence en conditions idéales : <?= number_format($detail['reference']['rendement'], 1, ',', ' ') ?> t/ha
            (<?= htmlspecialchars($s['nom_categorie']) ?>). Chaque facteur le réduit ou l'augmente.</p>

        <!-- Parcours des facteurs pour afficher leur valeur et leur explication -->
        <?php foreach ($facteurs as $nom => [$valeur, $explication]): ?>
            <div class="facteur">
                <div class="facteur-titre"><strong><?= $nom ?></strong><span>× <?= number_format($valeur, 2, ',', ' ') ?></span></div>

                <!-- Barre visuelle représentant la valeur du facteur -->
                <!-- min(100, ...) limite la largeur à 100 % -->
                <div class="progression"><span style="width: <?= min(100, round($valeur / 1.1 * 100)) ?>%"></span></div>

                <!-- Explication de la valeur du facteur -->
                <small class="muted"><?= $explication ?></small>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Deuxième bloc : bilan financier de la simulation -->
    <div class="carte">
        <h2><?= icone('argent') ?> Bilan financier</h2>

        <!-- Barre représentant le revenu par rapport à la valeur maximale -->
        <div class="barre-finance">
            <span>Revenu</span>
            <div><i class="revenu" style="width: <?= round($s['revenu'] / $maxFinance * 100) ?>%"></i></div>
            <b><?= number_format($s['revenu'], 0, ',', ' ') ?> DT</b>
        </div>

        <!-- Barre représentant le coût par rapport à la valeur maximale -->
        <div class="barre-finance">
            <span>Coût</span>
            <div><i class="cout" style="width: <?= round($s['cout'] / $maxFinance * 100) ?>%"></i></div>
            <b><?= number_format($s['cout'], 0, ',', ' ') ?> DT</b>
        </div>

        <!-- Affichage de la marge et de sa classe CSS selon son signe -->
        <p class="resultat-marge <?= $s['marge'] < 0 ? 'negatif' : 'positif' ?>">
            Marge : <?= number_format($s['marge'], 0, ',', ' ') ?> DT
            <small>soit <?= number_format($s['marge'] / $s['superficie'], 0, ',', ' ') ?> DT par hectare</small>
        </p>

        <!-- Informations complémentaires sur le prix de vente et les coûts -->
        <ul class="infos">
            <li><?= icone('categorie') ?> Prix de vente : <?= number_format($detail['reference']['prix'], 0, ',', ' ') ?> DT/t
                <?= $s['variation_prix'] != 0 ? '(' . ($s['variation_prix'] > 0 ? '+' : '') . $s['variation_prix'] . ' % cette saison)' : '' ?></li>
            <li><?= icone('sol') ?> Coût de base : <?= number_format($detail['reference']['cout'], 0, ',', ' ') ?> DT/ha + engrais + eau</li>
        </ul>
    </div>
</div>

<!-- Préparation des données du dernier résultat pour la visualisation 3D -->
<?php $parcelles3d = [$historique[0] + ['titre' => $s['nom']]];      // bonus : la 3D du dernier résultat

// Inclusion du composant de visualisation 3D.
require '../partials/parcelle_3d.php'; ?>

<!-- Actions proposées à l'agriculteur -->
<div class="actions-page espace-bas">

    <!-- Modifier les paramètres pour effectuer un nouveau calcul -->
    <a class="bouton" href="formSimulation.php?id=<?= $s['id_simulation'] ?>"><?= icone('modifier') ?> Changer les paramètres et recalculer</a>

    <!-- Accéder au formulaire de plantation avec la parcelle et la culture déjà sélectionnées -->
    <a class="bouton bouton-clair" href="formPlantation.php?parcelle=<?= $s['id_parcelle'] ?>&amp;culture=<?= $s['id_culture'] ?>"><?= icone('culture') ?> Planter cette culture</a>
</div>

<!-- Historique des résultats (entité Résultat_Simulation) : chaque calcul est conservé -->

<!-- Titre et nombre de résultats enregistrés -->
<div class="entete-section">
    <div>
        <h2>Historique des résultats</h2>
        <p><?= count($historique) ?> calcul(s). Cochez-en 2 à 4 pour les comparer.</p>
    </div>
</div>

<!-- Graphique d'évolution : un bâton par calcul, affiché à partir de 2 calculs -->
<?php if (count($evolution) >= 2):
    // Différence entre le dernier calcul et le précédent
    $ecart = $evolution[count($evolution) - 1]['marge_ha'] - $evolution[count($evolution) - 2]['marge_ha']; ?>
<div class="carte espace-bas">
    <h2><?= icone('graphique') ?> Évolution de la marge par hectare</h2>
    <div class="graphique evolution">
        <?php foreach ($evolution as $r): ?>
            <div class="barre" title="<?= htmlspecialchars($r['parametres']) ?>">
                <div><span class="<?= $r['marge_ha'] < 0 ? 'serie-perte' : '' ?>" style="height: <?= max(3, round(abs($r['marge_ha']) / $maxEvolution * 100)) ?>%"></span></div>
                <strong class="<?= $r['marge_ha'] < 0 ? 'negatif' : '' ?>"><?= number_format($r['marge_ha'], 0, ',', ' ') ?></strong>
                <small><?= date('d/m H:i', strtotime($r['date_calcul'])) ?></small>
            </div>
        <?php endforeach; ?>
    </div>
    <p class="muted">Valeurs en DT par hectare ; un bâton rouge indique une perte. Dernier calcul :
        <strong class="<?= $ecart < 0 ? 'negatif' : 'positif' ?>"><?= ($ecart > 0 ? '+' : '') . number_format($ecart, 0, ',', ' ') ?> DT/ha</strong>
        par rapport au précédent.</p>
</div>
<?php endif; ?>

<!-- Formulaire qui envoie les identifiants des résultats sélectionnés vers comparer.php -->
<form id="comparer" method="GET" action="comparer.php" class="barre-comparer" onsubmit="return validerComparaison(this)">
    <span><?= icone('graphique') ?> <b id="nb-coches">0</b> résultat(s) choisi(s)</span>
    <span class="erreur" id="erreur_comparer"></span>
    <button type="submit"><?= icone('graphique') ?> Comparer</button>
</form>

<!-- Tableau présentant tous les résultats historiques de la simulation -->
<div class="tableau">
<table>
    <tr><th></th><th>Calcul</th><th>Rendement</th><th>Marge</th><th>Risque</th><th>Commentaire</th><th>Actions</th></tr>

    <!-- Parcours de l'historique pour afficher chaque résultat -->
    <?php foreach ($historique as $r): ?>
        <tr>

            <!-- Case à cocher pour sélectionner ce résultat dans la comparaison -->
            <td><input type="checkbox" name="ids[]" value="<?= $r['id_resultat'] ?>" form="comparer" onchange="compterCoches()" aria-label="Comparer"></td>

            <!-- Date du calcul et indication si le résultat a été retenu -->
            <td class="nowrap"><?= date('d/m/Y H:i', strtotime($r['date_calcul'])) ?>
                <?php if ($r['retenu']): ?><span class="badge badge-admin"><?= icone('etoile') ?> retenu</span><?php endif; ?>

                <!-- Paramètres utilisés lors de ce calcul -->
                <span class="sous-texte"><?= htmlspecialchars($r['parametres']) ?></span></td>

            <!-- Rendement obtenu -->
            <td class="nowrap"><?= number_format($r['rendement'], 2, ',', ' ') ?> t/ha</td>

            <!-- Marge avec une classe CSS selon qu'elle est positive ou négative -->
            <td class="nowrap <?= $r['marge'] < 0 ? 'negatif' : 'positif' ?>"><?= number_format($r['marge'], 0, ',', ' ') ?> DT</td>

            <!-- Niveau de risque -->
            <td><span class="badge <?= SimulationC::classeRisque($r['risque']) ?>"><?= $r['risque'] ?></span></td>

            <!-- Commentaire associé au résultat -->
            <td><?= htmlspecialchars($r['commentaire']) ?></td>

            <!-- Actions disponibles pour chaque résultat -->
            <td>

                <!-- Modifier le commentaire ou le statut retenu -->
                <a class="action" href="formResultat.php?id=<?= $r['id_resultat'] ?>"><?= icone('modifier') ?> Annoter</a>

                <!-- Supprimer ce résultat de l'historique -->
                <form method="POST" action="supprimerResultat.php" class="en-ligne" onsubmit="return confirm('Supprimer ce résultat ?')">

                    <!-- Jeton CSRF pour sécuriser la suppression -->
                    <?= champCsrf() ?>

                    <!-- Identifiant du résultat à supprimer -->
                    <input type="hidden" name="id" value="<?= $r['id_resultat'] ?>">

                    <button type="submit" class="action supprimer" title="Supprimer"><?= icone('supprimer') ?></button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
</table>
</div>

<!-- Inclusion du pied de page commun -->
<?php require '../layout/bas.php'; ?>