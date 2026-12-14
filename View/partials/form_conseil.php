<?php
// Formulaire de conseil partagé par le Front Office et le Back Office.
// Variables attendues :
//   $conseil    : valeurs (titre, contenu, type_culture, saison, statut, id_categorie_conseil)
//   $erreurs    : erreurs PHP ['champ' => 'message']
//   $categories : catégories de conseils (CategorieConseilC::listeCategories)
//   $avecStatut : true dans le Back Office (l'admin choisit le statut), false pour l'agriculteur (règle CO3)
//   $retour     : page du bouton "Annuler"
?>
<form method="POST" novalidate onsubmit="return validerConseil(this)">
    <?= champCsrf() ?>

    <label for="titre">Titre</label>
    <input type="text" id="titre" name="titre" value="<?= htmlspecialchars($conseil['titre']) ?>" placeholder="Ex. Arroser tôt le matin en été">
    <span class="erreur" id="erreur_titre"><?= $erreurs['titre'] ?? '' ?></span>

    <div class="ligne-form ligne-form-3">
        <div>
            <label for="id_categorie_conseil">Catégorie</label>
            <select id="id_categorie_conseil" name="id_categorie_conseil">
                <option value="">-- Choisir --</option>
                <?php foreach ($categories as $k): ?>
                    <option value="<?= $k['id_categorie_conseil'] ?>" <?= $k['id_categorie_conseil'] == $conseil['id_categorie_conseil'] ? 'selected' : '' ?>><?= htmlspecialchars($k['nom']) ?></option>
                <?php endforeach; ?>
            </select>
            <span class="erreur" id="erreur_id_categorie_conseil"><?= $erreurs['id_categorie_conseil'] ?? '' ?></span>
        </div>
        <div>
            <label for="type_culture">Type de culture</label>
            <select id="type_culture" name="type_culture">
                <option value="">-- Choisir --</option>
                <?php foreach (ConseilAgricoleC::TYPES_CULTURE as $t): ?>
                    <option value="<?= htmlspecialchars($t) ?>" <?= $t === $conseil['type_culture'] ? 'selected' : '' ?>><?= htmlspecialchars($t) ?></option>
                <?php endforeach; ?>
            </select>
            <span class="erreur" id="erreur_type_culture"><?= $erreurs['type_culture'] ?? '' ?></span>
        </div>
        <div>
            <label for="saison">Saison</label>
            <select id="saison" name="saison">
                <option value="">-- Choisir --</option>
                <?php foreach (ConseilAgricoleC::SAISONS as $s): ?>
                    <option value="<?= htmlspecialchars($s) ?>" <?= $s === $conseil['saison'] ? 'selected' : '' ?>><?= ucfirst(htmlspecialchars($s)) ?></option>
                <?php endforeach; ?>
            </select>
            <span class="erreur" id="erreur_saison"><?= $erreurs['saison'] ?? '' ?></span>
        </div>
    </div>

    <label for="contenu">Contenu du conseil</label>
    <textarea id="contenu" name="contenu" rows="7" placeholder="Expliquez quoi faire, quand et pourquoi (20 caractères minimum)."><?= htmlspecialchars($conseil['contenu']) ?></textarea>
    <span class="erreur" id="erreur_contenu"><?= $erreurs['contenu'] ?? '' ?></span>

    <?php if ($avecStatut): ?>
        <label for="statut">Statut</label>
        <select id="statut" name="statut">
            <?php foreach (ConseilAgricoleC::STATUTS as $s): ?>
                <option value="<?= htmlspecialchars($s) ?>" <?= $s === $conseil['statut'] ? 'selected' : '' ?>><?= ucfirst(htmlspecialchars($s)) ?></option>
            <?php endforeach; ?>
        </select>
        <span class="erreur" id="erreur_statut"><?= $erreurs['statut'] ?? '' ?></span>
    <?php else: ?>
        <p class="muted"><?= icone('conseil') ?> Votre conseil sera visible par tous les agriculteurs après validation par l'administrateur.</p>
    <?php endif; ?>

    <div class="actions-form">
        <a class="bouton bouton-clair" href="<?= $retour ?>">Annuler</a>
        <button type="submit">Enregistrer</button>
    </div>
</form>
