<?php
// Formulaire d'un résultat (Front Office et Back Office) : les chiffres sont affichés, pas modifiables.
// Variables attendues : $res (ligne de ResultatSimulationC::getResultat), $erreurs, $retour
?>
<p class="muted">Calcul du <?= date('d/m/Y à H:i', strtotime($res['date_calcul'])) ?> — <?= htmlspecialchars($res['parametres']) ?></p>
<div class="chiffres">
    <div><strong><?= number_format($res['rendement'], 2, ',', ' ') ?></strong><span>t/ha</span></div>
    <div><strong><?= number_format($res['production'], 1, ',', ' ') ?></strong><span>tonnes</span></div>
    <div class="<?= $res['marge'] < 0 ? 'negatif' : 'positif' ?>"><strong><?= number_format($res['marge'], 0, ',', ' ') ?></strong><span>DT de marge</span></div>
</div>
<form method="POST" novalidate onsubmit="return validerResultat(this)">
    <?= champCsrf() ?>
    <label for="commentaire">Commentaire</label>
    <textarea id="commentaire" name="commentaire" placeholder="Ex. Bon compromis entre l'eau et la marge."><?= htmlspecialchars($res['commentaire']) ?></textarea>
    <span class="erreur" id="erreur_commentaire"><?= $erreurs['commentaire'] ?? '' ?></span>

    <label class="case-retenu">
        <input type="checkbox" name="retenu" value="1" <?= $res['retenu'] ? 'checked' : '' ?>>
        Retenir ce résultat (un seul résultat retenu par simulation)
    </label>

    <div class="actions-form">
        <a class="bouton bouton-clair" href="<?= $retour ?>">Annuler</a>
        <button type="submit">Enregistrer</button>
    </div>
</form>
