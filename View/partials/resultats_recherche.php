<?php
// Page de recherche commune au Front et au Back Office.
// Variables attendues : $haut (front_haut ou back_haut), $idRecherche (id de l'agriculteur, ou null pour l'administrateur)
$recherche = is_string($_GET['recherche'] ?? '') ? mb_substr(trim(mb_scrub($_GET['recherche'] ?? '')), 0, 100) : '';
$assezLong = mb_strlen($recherche) >= RechercheC::LONGUEUR_MIN;
$groupes = $assezLong ? (new RechercheC())->rechercher($recherche, $idRecherche) : [];
$mots = RechercheC::mots($recherche);
$total = array_sum(array_map(fn($g) => count($g['resultats']), $groupes));

// « Voir tout » : une seule rubrique, complète
$groupeChoisi = $_GET['groupe'] ?? '';
$groupeChoisi = is_string($groupeChoisi) && isset($groupes[$groupeChoisi]) ? $groupeChoisi : '';
$lien = fn($groupe) => 'recherche.php?' . htmlspecialchars(http_build_query(array_filter(['recherche' => $recherche, 'groupe' => $groupe])));

$titre = 'Recherche';
$pageActive = 'recherche';
require '../layout/' . $haut . '.php';
?>
<section class="carte espace-bas">
    <h2><?= icone('chercher') ?> Rechercher dans <?= $idRecherche === null ? 'tout le site' : 'mon espace' ?></h2>
    <form class="filtres recherche-globale" method="GET" role="search">
        <div class="champ-recherche">
            <?= icone('chercher') ?>
            <input type="search" name="recherche" value="<?= htmlspecialchars($recherche) ?>" maxlength="100" aria-label="Mot à rechercher"
                   placeholder="Olivier, irrigation, Nabeul…" <?= $recherche === '' ? 'autofocus' : '' ?>>
        </div>
        <button type="submit">Rechercher</button>
    </form>
    <?php if ($recherche === ''): ?>
        <p class="muted">Tapez un ou plusieurs mots. Les accents et les majuscules ne comptent pas : « ble » trouve « Blé ».
            Le début d'un mot suffit : « irrig » trouve « irrigation ».</p>
    <?php elseif (!$assezLong): ?>
        <p class="muted">Tapez au moins <?= RechercheC::LONGUEUR_MIN ?> caractères.</p>
    <?php else: ?>
        <p class="muted"><strong><?= $total ?></strong> résultat<?= $total > 1 ? 's' : '' ?> pour « <?= htmlspecialchars($recherche) ?> »</p>
    <?php endif; ?>

    <?php if (count($groupes) > 1): ?>
        <!-- Un bouton par rubrique trouvée, avec son nombre de résultats -->
        <nav class="saisons" aria-label="Choisir une rubrique">
            <a class="action<?= $groupeChoisi === '' ? ' saison-choisie' : '' ?>" href="<?= $lien('') ?>">Tout (<?= $total ?>)</a>
            <?php foreach ($groupes as $cle => $g): ?>
                <a class="action<?= $groupeChoisi === $cle ? ' saison-choisie' : '' ?>" href="<?= $lien($cle) ?>"><?= $g['nom'] ?> (<?= count($g['resultats']) ?>)</a>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>
</section>

<?php if ($assezLong && $total === 0): ?>
    <p class="carte vide">Aucun résultat. Vérifiez l'orthographe ou essayez un mot plus court.</p>
<?php endif; ?>

<?php foreach ($groupes as $cle => $g): ?>
    <?php if ($groupeChoisi !== '' && $cle !== $groupeChoisi) { continue; } ?>
    <section class="carte espace-bas">
        <h2><?= icone($g['icone']) ?> <?= $g['nom'] ?> <span class="badge"><?= count($g['resultats']) ?></span></h2>
        <ul class="resultats">
            <?php foreach ($groupeChoisi !== '' ? $g['resultats'] : array_slice($g['resultats'], 0, RechercheC::PAR_GROUPE) as $r): ?>
                <li><a class="alerte" href="<?= htmlspecialchars($r['lien']) ?>"><?= icone($g['icone']) ?>
                    <span><strong><?= RechercheC::surligner($r['titre'], $mots) ?></strong>
                        <small><?= RechercheC::surligner($r['detail'], $mots) ?></small>
                        <?php if ($r['extrait'] !== ''): ?><small><?= RechercheC::surligner($r['extrait'], $mots) ?></small><?php endif; ?></span></a></li>
            <?php endforeach; ?>
        </ul>
        <?php if ($groupeChoisi === '' && count($g['resultats']) > RechercheC::PAR_GROUPE): ?>
            <a class="action" href="<?= $lien($cle) ?>"><?= icone('voir') ?> Voir les <?= count($g['resultats']) ?> résultats</a>
        <?php endif; ?>
    </section>
<?php endforeach; ?>
<?php require '../layout/bas.php'; ?>
