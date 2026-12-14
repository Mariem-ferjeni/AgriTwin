<?php
// Formulaire de recommandation partagé par le Front Office et le Back Office.
// Variables attendues :
//   $reco      : valeurs (id_parcelle, id_semence, statut, commentaire)
//   $erreurs   : erreurs PHP ['champ' => 'message']
//   $parcelles : parcelles proposées (ParcelleC::listeParcelles)
//   $semences  : catalogue (SemenceC::listeSemences)
//   $retour    : page du bouton "Annuler"
?>
<form method="POST" novalidate onsubmit="return validerRecommandation(this)" onchange="apercuScore(this)">
    <?= champCsrf() ?>

    <div class="ligne-form">
        <div>
            <label for="id_parcelle">Parcelle</label>
            <select id="id_parcelle" name="id_parcelle">
                <option value="">-- Choisir --</option>
                <?php foreach ($parcelles as $p): ?>
                    <option value="<?= $p['id_parcelle'] ?>" data-sol="<?= htmlspecialchars($p['type_sol']) ?>" <?= $p['id_parcelle'] == $reco['id_parcelle'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($p['nom'] . ' — sol ' . $p['type_sol']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <span class="erreur" id="erreur_id_parcelle"><?= $erreurs['id_parcelle'] ?? '' ?></span>
        </div>
        <div>
            <label for="id_semence">Semence</label>
            <select id="id_semence" name="id_semence">
                <option value="">-- Choisir --</option>
                <?php foreach ($semences as $se): ?>
                    <option value="<?= $se['id_semence'] ?>" data-sols="<?= htmlspecialchars($se['sols_adaptes']) ?>"
                            data-resistance="<?= $se['resistance_secheresse'] ?>" <?= $se['id_semence'] == $reco['id_semence'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($se['nom'] . ' (' . $se['variete'] . ') — sols : ' . str_replace(',', ', ', $se['sols_adaptes'])) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <span class="erreur" id="erreur_id_semence"><?= $erreurs['id_semence'] ?? '' ?></span>
        </div>
    </div>

    <label for="statut">Statut</label>
    <select id="statut" name="statut">
        <?php foreach (RecommandationSemenceC::STATUTS as $st): ?>
            <option value="<?= htmlspecialchars($st) ?>" <?= $st === $reco['statut'] ? 'selected' : '' ?>><?= ucfirst(htmlspecialchars($st)) ?></option>
        <?php endforeach; ?>
    </select>
    <span class="erreur" id="erreur_statut"><?= $erreurs['statut'] ?? '' ?></span>

    <label for="commentaire">Commentaire (facultatif)</label>
    <textarea id="commentaire" name="commentaire" placeholder="Ex. Semée en octobre sur 3 ha."><?= htmlspecialchars($reco['commentaire']) ?></textarea>
    <span class="erreur" id="erreur_commentaire"><?= $erreurs['commentaire'] ?? '' ?></span>

    <p class="muted">Le niveau d'adaptabilité est calculé automatiquement à partir du sol de la parcelle et de la semence.</p>
    <!-- Bonus : aperçu du score, mis à jour en JavaScript quand on change la parcelle ou la semence -->
    <p class="apercu-score" id="apercu-score">Choisissez une parcelle et une semence pour voir leur score.</p>
    <div class="actions-form">
        <a class="bouton bouton-clair" href="<?= $retour ?>">Annuler</a>
        <button type="submit">Enregistrer</button>
    </div>
</form>
