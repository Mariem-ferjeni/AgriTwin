<?php
// Formulaire de simulation (paramètres) partagé par le Front Office et le Back Office.
// Variables attendues :
//   $sim       : valeurs (nom, id_parcelle, id_culture, superficie, pluie_mm, temperature, irrigation_mm, engrais_kg_ha, variation_prix)
//   $erreurs   : erreurs PHP ['champ' => 'message']
//   $parcelles : parcelles proposées (ParcelleC::listeParcelles)
//   $cultures  : catalogue (CultureC::listeCultures)
//   $retour    : page du bouton "Annuler"
?>
<form method="POST" novalidate onsubmit="return validerSimulation(this)">
    <?= champCsrf() ?>

    <label for="nom">Nom de la simulation</label>
    <input type="text" id="nom" name="nom" value="<?= htmlspecialchars($sim['nom']) ?>" placeholder="Ex. Tomate avec goutte-à-goutte">
    <span class="erreur" id="erreur_nom"><?= $erreurs['nom'] ?? '' ?></span>

    <div class="ligne-form">
        <div>
            <label for="id_parcelle">Parcelle concernée</label>
            <select id="id_parcelle" name="id_parcelle">
                <option value="">-- Choisir --</option>
                <?php foreach ($parcelles as $p): ?>
                    <!-- data-superficie : utilisée par validation.js pour vérifier la surface (règle SI2) -->
                    <option value="<?= $p['id_parcelle'] ?>" data-superficie="<?= $p['superficie'] ?>" <?= $p['id_parcelle'] == $sim['id_parcelle'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($p['nom'] . ' — ' . $p['exploitation_nom']) ?> (<?= number_format($p['superficie'], 2, ',', ' ') ?> ha)
                    </option>
                <?php endforeach; ?>
            </select>
            <span class="erreur" id="erreur_id_parcelle"><?= $erreurs['id_parcelle'] ?? '' ?></span>
        </div>
        <div>
            <label for="id_culture">Culture concernée</label>
            <select id="id_culture" name="id_culture">
                <option value="">-- Choisir dans le catalogue --</option>
                <?php $categorie = '';
                foreach ($cultures as $c):
                    if ($c['nom_categorie'] !== $categorie):
                        if ($categorie !== '') echo '</optgroup>';
                        $categorie = $c['nom_categorie']; ?>
                        <optgroup label="<?= htmlspecialchars($categorie) ?>">
                    <?php endif; ?>
                    <option value="<?= $c['id_culture'] ?>" <?= $c['id_culture'] == $sim['id_culture'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($c['nom'] . ' (' . $c['variete'] . ')') ?>
                    </option>
                <?php endforeach;
                if ($categorie !== '') echo '</optgroup>'; ?>
            </select>
            <span class="erreur" id="erreur_id_culture"><?= $erreurs['id_culture'] ?? '' ?></span>
        </div>
    </div>

    <label>Saison prévue <small class="muted">(un clic remplit la pluie, la température et le prix)</small></label>
    <div class="choix-saisons">
        <!-- Raccourcis JavaScript : remplissent seulement les champs, l'agriculteur peut ensuite les modifier -->
        <button type="button" class="bouton-saison" onclick="remplirSaison(this.form, 180, 24, 15)"><?= icone('scenario') ?> Année sèche</button>
        <button type="button" class="bouton-saison" onclick="remplirSaison(this.form, 380, 20, 0)"><?= icone('scenario') ?> Année normale</button>
        <button type="button" class="bouton-saison" onclick="remplirSaison(this.form, 600, 18, -10)"><?= icone('pluie') ?> Année pluvieuse</button>
        <button type="button" class="bouton-saison" onclick="remplirSaison(this.form, 120, 31, 20)"><?= icone('mesure') ?> Canicule</button>
    </div>

    <div class="ligne-form ligne-form-3">
        <div>
            <label for="pluie_mm">Pluie de la saison (mm)</label>
            <input type="text" id="pluie_mm" name="pluie_mm" value="<?= htmlspecialchars($sim['pluie_mm']) ?>" placeholder="Ex. 380">
            <span class="erreur" id="erreur_pluie_mm"><?= $erreurs['pluie_mm'] ?? '' ?></span>
        </div>
        <div>
            <label for="temperature">Température moyenne (°C)</label>
            <input type="text" id="temperature" name="temperature" value="<?= htmlspecialchars($sim['temperature']) ?>" placeholder="Ex. 20">
            <span class="erreur" id="erreur_temperature"><?= $erreurs['temperature'] ?? '' ?></span>
        </div>
        <div>
            <label for="variation_prix">Prix de vente (%)</label>
            <input type="text" id="variation_prix" name="variation_prix" value="<?= htmlspecialchars($sim['variation_prix']) ?>" placeholder="Ex. -10 ou 15">
            <span class="erreur" id="erreur_variation_prix"><?= $erreurs['variation_prix'] ?? '' ?></span>
        </div>
    </div>

    <div class="ligne-form ligne-form-3">
        <div>
            <label for="superficie">Surface (ha)</label>
            <input type="text" id="superficie" name="superficie" value="<?= htmlspecialchars($sim['superficie']) ?>" placeholder="Ex. 2.5">
            <span class="erreur" id="erreur_superficie"><?= $erreurs['superficie'] ?? '' ?></span>
        </div>
        <div>
            <label for="irrigation_mm">Irrigation (mm / saison)</label>
            <input type="text" id="irrigation_mm" name="irrigation_mm" value="<?= htmlspecialchars($sim['irrigation_mm']) ?>" placeholder="0 = culture en sec">
            <span class="erreur" id="erreur_irrigation_mm"><?= $erreurs['irrigation_mm'] ?? '' ?></span>
        </div>
        <div>
            <label for="engrais_kg_ha">Engrais (kg / ha)</label>
            <input type="text" id="engrais_kg_ha" name="engrais_kg_ha" value="<?= htmlspecialchars($sim['engrais_kg_ha']) ?>" placeholder="Ex. 120">
            <span class="erreur" id="erreur_engrais_kg_ha"><?= $erreurs['engrais_kg_ha'] ?? '' ?></span>
        </div>
    </div>

    <div class="actions-form">
        <a class="bouton bouton-clair" href="<?= $retour ?>">Annuler</a>
        <button type="submit"><?= icone('simulation') ?> Lancer le calcul</button>
    </div>
</form>
