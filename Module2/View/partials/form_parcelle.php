<?php
// Formulaire de parcelle partagé par le Front Office et le Back Office.
// Variables attendues :
//   $par           : valeurs (nom, superficie, localisation, type_sol, latitude, longitude, id_exploitation)
//   $erreurs       : erreurs PHP ['champ' => 'message']
//   $exploitations : exploitations proposées (ParcelleC::occupationExploitations)
//   $retour        : page du bouton "Annuler"
?>
<form method="POST" novalidate onsubmit="return validerParcelle(this)">
    <?= champCsrf() ?>

    <label for="id_exploitation">Exploitation</label>
    <select id="id_exploitation" name="id_exploitation">
        <option value="">-- Choisir --</option>
        <?php foreach ($exploitations as $e): ?>
            <option value="<?= $e['id_exploitation'] ?>" <?= $e['id_exploitation'] == $par['id_exploitation'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($e['nom']) ?>
                <?= isset($backOffice) ? '(' . htmlspecialchars($e['proprietaire_nom'] . ' ' . $e['proprietaire_prenom']) . ')' : '' ?>
                — <?= number_format($e['superficie_totale'] - $e['superficie_utilisee'], 2, ',', ' ') ?> ha libres
            </option>
        <?php endforeach; ?>
    </select>
    <span class="erreur" id="erreur_id_exploitation"><?= $erreurs['id_exploitation'] ?? '' ?></span>

    <label for="nom">Nom de la parcelle</label>
    <input type="text" id="nom" name="nom" value="<?= htmlspecialchars($par['nom']) ?>" placeholder="Ex. Parcelle Nord">
    <span class="erreur" id="erreur_nom"><?= $erreurs['nom'] ?? '' ?></span>

    <div class="ligne-form">
        <div>
            <label for="superficie">Superficie (ha)</label>
            <input type="text" id="superficie" name="superficie" value="<?= htmlspecialchars($par['superficie']) ?>" placeholder="Ex. 3.5">
            <span class="erreur" id="erreur_superficie"><?= $erreurs['superficie'] ?? '' ?></span>
        </div>
        <div>
            <label for="type_sol">Type de sol</label>
            <select id="type_sol" name="type_sol">
                <option value="">-- Choisir --</option>
                <?php foreach (ParcelleC::TYPES_SOL as $sol): ?>
                    <option value="<?= $sol ?>" <?= $sol === $par['type_sol'] ? 'selected' : '' ?>><?= ucfirst($sol) ?></option>
                <?php endforeach; ?>
            </select>
            <span class="erreur" id="erreur_type_sol"><?= $erreurs['type_sol'] ?? '' ?></span>
        </div>
    </div>

    <label for="localisation">Localisation</label>
    <input type="text" id="localisation" name="localisation" value="<?= htmlspecialchars($par['localisation']) ?>" placeholder="Ex. Nabeul - route de Béni Khiar">
    <span class="erreur" id="erreur_localisation"><?= $erreurs['localisation'] ?? '' ?></span>

    <!-- Bonus Module 2 : position GPS facultative. Un clic sur la carte remplit les deux champs. -->
    <label>Position sur la carte (facultatif) : cliquez sur l'emplacement de la parcelle</label>
    <div id="carte-choix" class="carte-leaflet carte-petite"></div>
    <div class="ligne-form">
        <div>
            <label for="latitude">Latitude</label>
            <input type="text" id="latitude" name="latitude" value="<?= htmlspecialchars($par['latitude'] ?? '') ?>" placeholder="Ex. 36.4561">
            <span class="erreur" id="erreur_latitude"><?= $erreurs['latitude'] ?? '' ?></span>
        </div>
        <div>
            <label for="longitude">Longitude</label>
            <input type="text" id="longitude" name="longitude" value="<?= htmlspecialchars($par['longitude'] ?? '') ?>" placeholder="Ex. 10.7357">
            <span class="erreur" id="erreur_longitude"></span>
        </div>
    </div>

    <div class="actions-form">
        <a class="bouton bouton-clair" href="<?= $retour ?>">Annuler</a>
        <button type="submit">Enregistrer</button>
    </div>
</form>

<!-- Leaflet : bibliothèque de cartes (chargée depuis Internet) + fond de carte OpenStreetMap -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
(function () {
    if (typeof L === 'undefined') return;     // pas d'Internet : on peut toujours saisir les coordonnées à la main
    const champLat = document.getElementById('latitude');
    const champLng = document.getElementById('longitude');
    const dejaPlacee = champLat.value !== '' && champLng.value !== '';
    // Centrée sur la parcelle si elle a déjà une position, sinon sur la Tunisie
    const depart = dejaPlacee ? [champLat.value, champLng.value] : [34.5, 9.6];
    const carte = L.map('carte-choix', { scrollWheelZoom: false }).setView(depart, dejaPlacee ? 13 : 6);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '© OpenStreetMap' }).addTo(carte);
    let marqueur = dejaPlacee ? L.marker(depart).addTo(carte) : null;

    carte.on('click', function (e) {
        champLat.value = e.latlng.lat.toFixed(6);
        champLng.value = e.latlng.lng.toFixed(6);
        if (marqueur) {
            marqueur.setLatLng(e.latlng);
        } else {
            marqueur = L.marker(e.latlng).addTo(carte);
        }
    });
})();
</script>
