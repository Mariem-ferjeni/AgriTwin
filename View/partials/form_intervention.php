<?php
// Formulaire d'intervention partagé par le Front Office et le Back Office.
// Variables attendues :
//   $inter     : valeurs (type_intervention, date_intervention, statut, cout, description, id_parcelle)
//   $erreurs   : erreurs PHP ['champ' => 'message']
//   $parcelles : parcelles proposées (ParcelleC::listeParcelles)
//   $retour    : page du bouton "Annuler"
?>
<form method="POST" novalidate onsubmit="return validerIntervention(this)">
    <?= champCsrf() ?>

    <label for="id_parcelle">Parcelle</label>
    <select id="id_parcelle" name="id_parcelle">
        <option value="">-- Choisir --</option>
        <?php foreach ($parcelles as $p): ?>
            <option value="<?= $p['id_parcelle'] ?>" <?= $p['id_parcelle'] == $inter['id_parcelle'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($p['nom'] . ' — ' . $p['exploitation_nom']) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <span class="erreur" id="erreur_id_parcelle"><?= $erreurs['id_parcelle'] ?? '' ?></span>

    <div class="ligne-form">
        <div>
            <label for="type_intervention">Type d'intervention</label>
            <select id="type_intervention" name="type_intervention">
                <option value="">-- Choisir --</option>
                <?php foreach (InterventionC::TYPES as $t): ?>
                    <option value="<?= htmlspecialchars($t) ?>" <?= $t === $inter['type_intervention'] ? 'selected' : '' ?>><?= ucfirst(htmlspecialchars($t)) ?></option>
                <?php endforeach; ?>
            </select>
            <span class="erreur" id="erreur_type_intervention"><?= $erreurs['type_intervention'] ?? '' ?></span>
        </div>
        <div>
            <label for="statut">Statut</label>
            <select id="statut" name="statut">
                <?php foreach (InterventionC::STATUTS as $s): ?>
                    <option value="<?= htmlspecialchars($s) ?>" <?= $s === $inter['statut'] ? 'selected' : '' ?>><?= ucfirst(htmlspecialchars($s)) ?></option>
                <?php endforeach; ?>
            </select>
            <span class="erreur" id="erreur_statut"><?= $erreurs['statut'] ?? '' ?></span>
        </div>
    </div>

    <div class="ligne-form">
        <div>
            <label for="date_intervention">Date</label>
            <input type="date" id="date_intervention" name="date_intervention" value="<?= htmlspecialchars($inter['date_intervention']) ?>">
            <span class="erreur" id="erreur_date_intervention"><?= $erreurs['date_intervention'] ?? '' ?></span>
        </div>
        <div>
            <label for="cout">Coût (DT)</label>
            <input type="text" id="cout" name="cout" value="<?= htmlspecialchars($inter['cout']) ?>" placeholder="Ex. 250">
            <span class="erreur" id="erreur_cout"><?= $erreurs['cout'] ?? '' ?></span>
        </div>
    </div>

    <label for="description">Description (facultatif)</label>
    <textarea id="description" name="description" placeholder="Produit utilisé, quantité, main-d'œuvre…"><?= htmlspecialchars($inter['description']) ?></textarea>
    <span class="erreur" id="erreur_description"><?= $erreurs['description'] ?? '' ?></span>

    <div class="actions-form">
        <a class="bouton bouton-clair" href="<?= $retour ?>">Annuler</a>
        <button type="submit">Enregistrer</button>
    </div>
</form>
