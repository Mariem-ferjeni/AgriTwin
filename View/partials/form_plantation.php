<?php
// Formulaire de plantation partagé par le Front Office et le Back Office.
// Variables attendues :
//   $pla       : valeurs (date_plantation, superficie, id_parcelle, id_culture)
//   $erreurs   : erreurs PHP ['champ' => 'message']
//   $parcelles : parcelles proposées (ParcelleC::listeParcelles)
//   $cultures  : catalogue (CultureC::listeCultures)
//   $retour    : page du bouton "Annuler"
?>
<form method="POST" novalidate onsubmit="return validerPlantation(this)">
    <?= champCsrf() ?>

    <label for="id_parcelle">Parcelle</label>
    <select id="id_parcelle" name="id_parcelle">
        <option value="">-- Choisir --</option>
        <?php foreach ($parcelles as $p): ?>
            <option value="<?= $p['id_parcelle'] ?>" <?= $p['id_parcelle'] == $pla['id_parcelle'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($p['nom'] . ' — ' . $p['exploitation_nom']) ?> (<?= number_format($p['superficie'], 2, ',', ' ') ?> ha)
            </option>
        <?php endforeach; ?>
    </select>
    <span class="erreur" id="erreur_id_parcelle"><?= $erreurs['id_parcelle'] ?? '' ?></span>

    <label for="id_culture">Culture</label>
    <select id="id_culture" name="id_culture">
        <option value="">-- Choisir dans le catalogue --</option>
        <?php $categorie = '';
        foreach ($cultures as $c):
            // Un groupe <optgroup> par catégorie (les cultures sont triées par catégorie)
            if ($c['nom_categorie'] !== $categorie):
                if ($categorie !== '') echo '</optgroup>';
                $categorie = $c['nom_categorie']; ?>
                <optgroup label="<?= htmlspecialchars($categorie) ?>">
            <?php endif; ?>
            <option value="<?= $c['id_culture'] ?>" <?= $c['id_culture'] == $pla['id_culture'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($c['nom'] . ' (' . $c['variete'] . ')') ?>
            </option>
        <?php endforeach;
        if ($categorie !== '') echo '</optgroup>'; ?>
    </select>
    <span class="erreur" id="erreur_id_culture"><?= $erreurs['id_culture'] ?? '' ?></span>

    <div class="ligne-form">
        <div>
            <label for="date_plantation">Date de plantation</label>
            <input type="date" id="date_plantation" name="date_plantation" value="<?= htmlspecialchars($pla['date_plantation']) ?>" min="1950-01-01" max="<?= date('Y-m-d', strtotime('+1 year')) ?>">
            <span class="erreur" id="erreur_date_plantation"><?= $erreurs['date_plantation'] ?? '' ?></span>
        </div>
        <div>
            <label for="superficie">Surface plantée (ha)</label>
            <input type="text" id="superficie" name="superficie" value="<?= htmlspecialchars($pla['superficie']) ?>" placeholder="Ex. 2.5">
            <span class="erreur" id="erreur_superficie"><?= $erreurs['superficie'] ?? '' ?></span>
        </div>
    </div>

    <div class="actions-form">
        <a class="bouton bouton-clair" href="<?= $retour ?>">Annuler</a>
        <button type="submit">Enregistrer</button>
    </div>
</form>
