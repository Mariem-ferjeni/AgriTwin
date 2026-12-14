<?php
// READ (Front Office) : catalogue des semences (consultation seulement, géré par l'admin)
require_once '../../session.php';
require_once '../../Controller/SemenceC.php';
exigerAgriculteur();

$sc = new SemenceC();
$recherche = trim($_GET['recherche'] ?? '');
$filtreType = $_GET['type'] ?? '';
$filtreSol = $_GET['sol'] ?? '';
$liste = $sc->listeSemences($recherche, $filtreType, $filtreSol);

$titre = 'Catalogue des semences';
$pageActive = 'semences';
require '../layout/front_haut.php';
?>
<a class="action" href="recommandations.php"><?= icone('retour') ?> Semences conseillées</a>
<section class="bandeau">
    <img class="bandeau-photo" src="../assets/images/arrosage.jpg" alt="">
    <?= videoFond('../assets/videos/arrosage.mp4', 'bandeau-photo') ?>
    <h1>Catalogue des semences</h1>
    <p>Type de culture, sols adaptés, résistance à la sécheresse et besoins en traitement de chaque variété.</p>
</section>

<form class="filtres" method="GET">
    <div class="champ-recherche">
        <?= icone('chercher') ?>
        <input type="text" name="recherche" value="<?= htmlspecialchars($recherche) ?>" placeholder="Rechercher une semence…">
    </div>
    <select name="type">
        <option value="">Tous les types</option>
        <?php foreach (SemenceC::TYPES as $t): ?>
            <option value="<?= htmlspecialchars($t) ?>" <?= $t === $filtreType ? 'selected' : '' ?>><?= ucfirst(htmlspecialchars($t)) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="sol">
        <option value="">Tous les sols</option>
        <?php foreach (ParcelleC::TYPES_SOL as $sol): ?>
            <option value="<?= htmlspecialchars($sol) ?>" <?= $sol === $filtreSol ? 'selected' : '' ?>>Sol <?= htmlspecialchars($sol) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit">Filtrer</button>
    <?php if ($recherche !== '' || $filtreType !== '' || $filtreSol !== ''): ?><a class="action" href="semences.php">Effacer</a><?php endif; ?>
</form>

<?php if (empty($liste)): ?>
    <p class="carte vide">Aucune semence trouvée.</p>
<?php else: ?>
<div class="grille-cartes">
    <?php foreach ($liste as $s): ?>
        <article class="carte-element">
            <div class="carte-element-haut" style="background-image: url('<?= imageCulture($s['nom']) ?>')">
                <?= videoFond(videoCulture($s['nom']), 'video-carte') ?>
                <span class="badge"><?= htmlspecialchars($s['type_culture']) ?></span>
            </div>
            <div class="carte-element-corps">
                <h3><?= htmlspecialchars($s['nom']) ?> <small class="muted"><?= htmlspecialchars($s['variete']) ?></small></h3>
                <ul class="infos">
                    <li><?= icone('sol') ?> Sols : <?= htmlspecialchars(str_replace(',', ', ', $s['sols_adaptes'])) ?></li>
                    <li><?= icone('pluie') ?> Sécheresse : <span class="etoiles"><?= str_repeat('★', $s['resistance_secheresse']) ?><span><?= str_repeat('★', 5 - $s['resistance_secheresse']) ?></span></span></li>
                    <?php if ($s['besoins_traitement'] !== ''): ?><li><?= icone('intervention') ?> <?= htmlspecialchars($s['besoins_traitement']) ?></li><?php endif; ?>
                    <?php if ($s['description'] !== ''): ?><li><?= htmlspecialchars($s['description']) ?></li><?php endif; ?>
                </ul>
            </div>
        </article>
    <?php endforeach; ?>
</div>
<?php endif; ?>
<?php require '../layout/bas.php'; ?>
