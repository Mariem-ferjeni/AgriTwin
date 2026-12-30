<?php
// Bonus Module 2 : carte interactive des parcelles (Leaflet + OpenStreetMap).
// Incluse dans « Mes parcelles » (Front Office) et dans la liste des parcelles (Back Office).
// Variable attendue : $liste = les parcelles affichées par la page (les filtres s'appliquent donc aussi à la carte)

// Une couleur par type de sol (même ordre que ParcelleC::TYPES_SOL)
$couleursSol = ['argileux' => '#9c5a3c', 'sableux' => '#e2a54a', 'limoneux' => '#6f9a5b',
                'calcaire' => '#8c8c84', 'humifère' => '#3b2f22'];

// On garde seulement les parcelles qui ont une position
$points = [];
foreach ($liste as $p) {
    if ($p['latitude'] !== null && $p['longitude'] !== null) {
        $points[] = [
            'lat'          => (float) $p['latitude'],
            'lng'          => (float) $p['longitude'],
            'nom'          => $p['nom'],
            'exploitation' => $p['exploitation_nom'],
            'superficie'   => (float) $p['superficie'],
            'sol'          => $p['type_sol'],
            // Front Office : fiche de la parcelle ; Back Office : son formulaire
            'lien'         => (isset($backOffice) ? 'formParcelle.php?id=' : 'parcelle.php?id=') . $p['id_parcelle']
        ];
    }
}
$sansPosition = count($liste) - count($points);
?>
<div class="carte espace-bas">
    <h3><?= icone('lieu') ?> Carte des parcelles</h3>
    <p class="muted">
        <?= count($points) ?> parcelle(s) sur la carte<?= $sansPosition > 0 ? " · $sansPosition sans position (modifiez-la pour la placer)" : '' ?>.
        Couleur = type de sol, taille du cercle = superficie. Cliquez sur un cercle pour voir la parcelle.
    </p>
    <div id="carte-parcelles" class="carte-leaflet"></div>
    <div class="legende-sol">
        <?php foreach ($couleursSol as $sol => $couleur): ?>
            <span><i style="background: <?= $couleur ?>"></i><?= ucfirst($sol) ?></span>
        <?php endforeach; ?>
    </div>
</div>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
(function () {
    if (typeof L === 'undefined') return;     // pas d'Internet : la carte ne s'affiche pas, le reste de la page fonctionne
    // Données préparées en PHP (json_encode protège les caractères spéciaux)
    const parcelles = <?= json_encode($points, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const couleurs = <?= json_encode($couleursSol) ?>;

    // Affiche un texte sans l'interpréter comme du HTML (protection XSS dans les bulles)
    function texte(valeur) {
        const div = document.createElement('div');
        div.textContent = valeur;
        return div.innerHTML;
    }

    const carte = L.map('carte-parcelles', { scrollWheelZoom: false }).setView([34.5, 9.6], 6);   // Tunisie ; zoom avec + et -
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '© OpenStreetMap' }).addTo(carte);

    const positions = [];
    parcelles.forEach(function (p) {
        L.circleMarker([p.lat, p.lng], {
            radius: 7 + Math.sqrt(p.superficie) * 2,      // plus la parcelle est grande, plus le cercle est grand
            color: couleurs[p.sol],
            fillColor: couleurs[p.sol],
            fillOpacity: 0.6
        }).addTo(carte).bindPopup(
            '<strong>' + texte(p.nom) + '</strong><br>' + texte(p.exploitation) + '<br>'
            + p.superficie.toLocaleString('fr-FR') + ' ha · sol ' + texte(p.sol)
            + '<br><a href="' + p.lien + '">Voir la parcelle</a>'
        );
        positions.push([p.lat, p.lng]);
    });
    // Zoom automatique pour voir toutes les parcelles
    if (positions.length > 0) {
        carte.fitBounds(positions, { padding: [40, 40], maxZoom: 13 });
    }
})();
</script>
