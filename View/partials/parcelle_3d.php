<?php
// Bonus Module 5 : parcelle simulée en 3D interactive (Three.js), dessinée par View/assets/scene3d.js.
// Incluse dans le détail d'une simulation (1 scène) et dans la comparaison (2 à 4 scènes côte à côte).
// Variable attendue : $parcelles3d = des lignes de ResultatSimulationC (culture_nom, nom_categorie, rendement,
// risque, parametres) + une clé 'titre'.
$nomsModeles = ['tomate' => 'plants de tomates', 'olivier' => 'oliviers', 'palmier' => 'palmiers dattiers',
                'grenadier' => 'grenadiers', 'citronnier' => 'citronniers', 'oranger' => 'orangers',
                'pommier' => 'pommiers', 'vigne' => 'pieds de vigne', 'cereale' => 'céréales', 'generique' => 'plants'];
?>
<div class="carte espace-bas">
    <h2><?= icone('simulation') ?> Parcelle<?= count($parcelles3d) > 1 ? 's' : '' ?> en 3D</h2>
    <p class="muted">Glissez pour tourner autour de la parcelle, utilisez la molette pour zoomer.
        Le modèle dépend de la culture ; la taille des plantes et le nombre de fruits suivent le rendement.</p>
    <div class="grille-3d">
        <?php foreach ($parcelles3d as $r):
            // Toutes les valeurs viennent du résultat enregistré (rien n'est choisi par l'utilisateur)
            // Même référence que le calcul : celle de la culture (palmier dattier), sinon celle de sa catégorie
            // (defined() : la constante REFERENCES_CULTURE n'existe que dans la version de SimulationC avec le palmier)
            $parCulture = defined('SimulationC::REFERENCES_CULTURE') ? constant('SimulationC::REFERENCES_CULTURE') : [];
            $reference = $parCulture[mb_strtolower($r['culture_nom'])]
                ?? SimulationC::REFERENCES[$r['nom_categorie']] ?? SimulationC::REFERENCE_DEFAUT;
            $donnees = SimulationC::lireParametres($r['parametres']) + [
                'modele'     => SimulationC::modele3D($r['culture_nom']),
                'croissance' => round(min(1.1, max(0.1, $r['rendement'] / $reference['rendement'])), 2),
                'besoin'     => $reference['eau'],
            ]; ?>
            <figure>
                <div class="scene-3d" data-scene="<?= htmlspecialchars(json_encode($donnees)) ?>">
                    <p class="muted">Chargement de la vue 3D… (Three.js a besoin d'Internet)</p>
                </div>
                <figcaption>
                    <strong><?= htmlspecialchars($r['titre']) ?></strong>
                    <?= htmlspecialchars($r['culture_nom']) ?> → <?= $nomsModeles[$donnees['modele']] ?>
                    · <?= number_format($donnees['superficie'], 2, ',', ' ') ?> ha
                    · <?= round($donnees['croissance'] * 100) ?> % du rendement idéal
                    · risque <?= $r['risque'] ?>
                </figcaption>
                <label class="eau-3d">Irrigation (aperçu) : <output><?= $donnees['irrigation'] ?></output> mm
                    <input type="range" min="0" max="1000" step="10" value="<?= $donnees['irrigation'] ?>">
                </label>
            </figure>
        <?php endforeach; ?>
    </div>
    <p class="muted">Le curseur change seulement le dessin (sol, flaques, gouttes). Pour recalculer le rendement,
        utilisez « Changer les paramètres et recalculer ».</p>
</div>
<!-- Three.js (bibliothèque 3D) et OrbitControls (rotation + zoom à la souris), chargés depuis Internet -->
<script type="importmap">
{ "imports": { "three": "https://unpkg.com/three@0.160.0/build/three.module.js",
               "three/addons/": "https://unpkg.com/three@0.160.0/examples/jsm/" } }
</script>
<script type="module" src="../assets/scene3d.js"></script>
