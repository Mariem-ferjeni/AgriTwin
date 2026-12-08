<?php
// Formulaire d'observation partagé par le Front Office et le Back Office.
// Variables attendues :
//   $obs       : valeurs (titre, type_observation, gravite, description, date_observation, photo, id_parcelle)
//   $erreurs   : erreurs PHP ['champ' => 'message']
//   $parcelles : parcelles proposées (ParcelleC::listeParcelles)
//   $retour    : page du bouton "Annuler"
?>
<!-- enctype multipart/form-data : obligatoire pour envoyer un fichier (la photo) -->
<form method="POST" enctype="multipart/form-data" novalidate onsubmit="return validerObservation(this)">
    <?= champCsrf() ?>

    <label for="titre">Titre</label>
    <input type="text" id="titre" name="titre" value="<?= htmlspecialchars($obs['titre']) ?>" placeholder="Ex. Feuilles jaunies sur les orangers">
    <span class="erreur" id="erreur_titre"><?= $erreurs['titre'] ?? '' ?></span>

    <div class="ligne-form">
        <div>
            <label for="id_parcelle">Parcelle</label>
            <select id="id_parcelle" name="id_parcelle">
                <option value="">-- Choisir --</option>
                <?php foreach ($parcelles as $p): ?>
                    <option value="<?= $p['id_parcelle'] ?>" <?= $p['id_parcelle'] == $obs['id_parcelle'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($p['nom'] . ' — ' . $p['exploitation_nom']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <span class="erreur" id="erreur_id_parcelle"><?= $erreurs['id_parcelle'] ?? '' ?></span>
        </div>
        <div>
            <label for="date_observation">Date de l'observation</label>
            <input type="date" id="date_observation" name="date_observation" value="<?= htmlspecialchars($obs['date_observation']) ?>">
            <span class="erreur" id="erreur_date_observation"><?= $erreurs['date_observation'] ?? '' ?></span>
        </div>
    </div>

    <div class="ligne-form">
        <div>
            <label for="type_observation">Type</label>
            <select id="type_observation" name="type_observation">
                <option value="">-- Choisir --</option>
                <?php foreach (ObservationC::TYPES as $t): ?>
                    <option value="<?= htmlspecialchars($t) ?>" <?= $t === $obs['type_observation'] ? 'selected' : '' ?>><?= ucfirst(htmlspecialchars($t)) ?></option>
                <?php endforeach; ?>
            </select>
            <span class="erreur" id="erreur_type_observation"><?= $erreurs['type_observation'] ?? '' ?></span>
        </div>
        <div>
            <label for="gravite">Gravité</label>
            <select id="gravite" name="gravite">
                <option value="">-- Choisir --</option>
                <?php foreach (ObservationC::GRAVITES as $g): ?>
                    <option value="<?= htmlspecialchars($g) ?>" <?= $g === $obs['gravite'] ? 'selected' : '' ?>><?= ucfirst(htmlspecialchars($g)) ?></option>
                <?php endforeach; ?>
            </select>
            <span class="erreur" id="erreur_gravite"><?= $erreurs['gravite'] ?? '' ?></span>
        </div>
    </div>

    <label for="description">Description</label>
    <textarea id="description" name="description" rows="5" placeholder="Ce que vous avez vu, où, sur combien de plants…"><?= htmlspecialchars($obs['description']) ?></textarea>
    <span class="erreur" id="erreur_description"><?= $erreurs['description'] ?? '' ?></span>

    <label for="photo">Photo (facultatif — JPG, PNG ou WEBP, 2 Mo maximum)</label>
    <?php if (!empty($obs['photo'])): ?>
        <div class="photo-actuelle">
            <img src="<?= ObservationC::urlPhoto($obs) ?>" alt="Photo actuelle">
            <label class="case-retenu"><input type="checkbox" name="retirer_photo" value="1"> Retirer la photo</label>
        </div>
    <?php endif; ?>
    <input type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp">
    <span class="erreur" id="erreur_photo"><?= $erreurs['photo'] ?? '' ?></span>

    <div class="actions-form">
        <a class="bouton bouton-clair" href="<?= $retour ?>">Annuler</a>
        <button type="submit">Enregistrer</button>
    </div>
</form>
