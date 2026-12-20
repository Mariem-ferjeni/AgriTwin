<?php
// Carte d'un conseil publié (Front Office). Variable attendue : $c (ligne de ConseilAgricoleC::SELECT_COMPLET)
// $c['raisons'] (facultatif) : pourquoi ce conseil est proposé à l'agriculteur
?>
<article class="carte-element">
    <div class="carte-element-haut" style="background-image: url('<?= imageTypeCulture($c['type_culture']) ?>')">
        <?= videoFond(videoCulture(basename(imageTypeCulture($c['type_culture']), '.jpg')), 'video-carte') ?>
        <span class="badge"><?= htmlspecialchars($c['categorie_nom']) ?></span>
    </div>
    <div class="carte-element-corps">
        <h3><?= htmlspecialchars($c['titre']) ?></h3>
        <p class="extrait"><?= htmlspecialchars(mb_strimwidth($c['contenu'], 0, 130, '…')) ?></p>
        <ul class="infos">
            <li><?= icone('culture') ?> <?= htmlspecialchars($c['type_culture']) ?> · <?= htmlspecialchars($c['saison']) ?></li>
            <li><?= icone('utilisateur') ?> <?= $c['auteur_role'] === 'admin' ? 'Équipe AgriTwin' : htmlspecialchars($c['auteur_prenom'] . ' ' . $c['auteur_nom']) ?>
                <?php if ($c['date_publication']): ?>· <?= date('d/m/Y', strtotime($c['date_publication'])) ?><?php endif; ?></li>
        </ul>
        <?php if (!empty($c['raisons'])): ?>
            <ul class="raisons" aria-label="Pourquoi ce conseil">
                <?php foreach ($c['raisons'] as [$icone, $texte]): ?>
                    <li><?= icone($icone) ?> <?= htmlspecialchars($texte) ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
    <div class="carte-element-pied">
        <a class="action" href="conseil.php?id=<?= $c['id_conseil'] ?>"><?= icone('voir') ?> Lire le conseil</a>
    </div>
</article>
