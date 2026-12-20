<?php
// Formulaire d'action agricole partagé par le Front Office et le Back Office.
// Variables attendues :
//   $act          : valeurs (nom_action, description, date_action, statut, id_observation)
//   $erreurs      : erreurs PHP ['champ' => 'message']
//   $observations : observations proposées (ObservationC::listeObservations)
//   $retour       : page du bouton "Annuler"
?>
<form method="POST" novalidate onsubmit="return validerAction(this)"
      <?= !empty($observation) ? 'data-date-observation="' . $observation['date_observation'] . '"' : '' ?>>
    <?= champCsrf() ?>

    <?php if (!empty($observation)): ?>
        <!-- Observation imposée (lien « Ajouter une action » ou modification) : affichée, pas modifiable, pas envoyée -->
        <label for="observation_concernee">Observation concernée</label>
        <input type="text" id="observation_concernee" readonly
               value="<?= htmlspecialchars(date('d/m/Y', strtotime($observation['date_observation'])) . ' — ' . $observation['titre'] . ' (' . $observation['parcelle_nom'] . ')') ?>">
    <?php else: ?>
    <label for="id_observation">Observation concernée</label>
    <select id="id_observation" name="id_observation">
        <option value="">-- Choisir --</option>
        <?php foreach ($observations as $o): ?>
            <option value="<?= $o['id_observation'] ?>" data-date="<?= $o['date_observation'] ?>" <?= $o['id_observation'] == $act['id_observation'] ? 'selected' : '' ?>>
                <?= htmlspecialchars(date('d/m/Y', strtotime($o['date_observation'])) . ' — ' . $o['titre'] . ' (' . $o['parcelle_nom'] . ')') ?>
            </option>
        <?php endforeach; ?>
    </select>
    <?php endif; ?>
    <span class="erreur" id="erreur_id_observation"><?= $erreurs['id_observation'] ?? '' ?></span>

    <label for="nom_action">Action</label>
    <input type="text" id="nom_action" name="nom_action" value="<?= htmlspecialchars($act['nom_action']) ?>" placeholder="Ex. Traitement au cuivre">
    <span class="erreur" id="erreur_nom_action"><?= $erreurs['nom_action'] ?? '' ?></span>

    <div class="ligne-form">
        <div>
            <label for="date_action">Date</label>
            <input type="date" id="date_action" name="date_action" value="<?= htmlspecialchars($act['date_action']) ?>">
            <span class="erreur" id="erreur_date_action"><?= $erreurs['date_action'] ?? '' ?></span>
        </div>
        <div>
            <label for="statut">Statut</label>
            <select id="statut" name="statut">
                <?php foreach (ActionAgricoleC::STATUTS as $s): ?>
                    <option value="<?= htmlspecialchars($s) ?>" <?= $s === $act['statut'] ? 'selected' : '' ?>><?= ucfirst(htmlspecialchars($s)) ?></option>
                <?php endforeach; ?>
            </select>
            <span class="erreur" id="erreur_statut"><?= $erreurs['statut'] ?? '' ?></span>
        </div>
    </div>

    <label for="description">Description (facultatif)</label>
    <textarea id="description" name="description" placeholder="Produit, dose, quantité d'eau…"><?= htmlspecialchars($act['description']) ?></textarea>
    <span class="erreur" id="erreur_description"><?= $erreurs['description'] ?? '' ?></span>

    <div class="actions-form">
        <a class="bouton bouton-clair" href="<?= $retour ?>">Annuler</a>
        <button type="submit">Enregistrer</button>
    </div>
</form>
