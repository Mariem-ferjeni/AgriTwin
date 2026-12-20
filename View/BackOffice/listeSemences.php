<?php
// READ (Back Office) : catalogue des semences + nombre de recommandations (LEFT JOIN) + filtres
require_once '../../session.php';
require_once '../../Controller/SemenceC.php';
exigerAdmin();

$sc = new SemenceC();
$recherche = trim($_GET['recherche'] ?? '');
$filtreType = $_GET['type'] ?? '';
$filtreSol = $_GET['sol'] ?? '';
$liste = $sc->listeSemences($recherche, $filtreType, $filtreSol);

$titre = 'Semences';
$pageActive = 'semences';
require '../layout/back_haut.php';
?>
<div class="entete-section">
    <div>
        <h2>Catalogue des semences</h2>
        <p>Sols adaptés, résistance à la sécheresse et besoins en traitement de chaque variété.</p>
    </div>
    <a class="bouton" href="formSemence.php"><?= icone('ajouter') ?> Ajouter une semence</a>
</div>

<form class="filtres" method="GET">
    <div class="champ-recherche">
        <?= icone('chercher') ?>
        <input type="text" name="recherche" value="<?= htmlspecialchars($recherche) ?>" placeholder="Rechercher une semence ou une variété…">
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
    <?php if ($recherche !== '' || $filtreType !== '' || $filtreSol !== ''): ?><a class="action" href="listeSemences.php">Effacer</a><?php endif; ?>
</form>

<div class="tableau">
<table>
    <tr><th>ID</th><th>Semence</th><th>Type</th><th>Sols adaptés</th><th>Sécheresse</th><th>Recommandations</th><th>Actions</th></tr>
    <?php if (empty($liste)): ?>
        <tr><td colspan="7" class="vide">Aucune semence trouvée.</td></tr>
    <?php endif; ?>
    <?php foreach ($liste as $s): ?>
        <tr>
            <td><?= $s['id_semence'] ?></td>
            <td><div class="cellule-photo"><img class="vignette" src="<?= imageCulture($s['nom']) ?>" alt="">
                <div><strong><?= htmlspecialchars($s['nom']) ?></strong>
                <span class="sous-texte">variété <?= htmlspecialchars($s['variete']) ?></span></div></div></td>
            <td><?= htmlspecialchars($s['type_culture']) ?></td>
            <td><?php foreach (explode(',', $s['sols_adaptes']) as $sol): ?><span class="badge badge-terre"><?= htmlspecialchars($sol) ?></span> <?php endforeach; ?></td>
            <td class="nowrap etoiles" data-tri="<?= $s['resistance_secheresse'] ?>"><?= str_repeat('★', $s['resistance_secheresse']) ?><span><?= str_repeat('★', 5 - $s['resistance_secheresse']) ?></span></td>
            <td><a href="listeRecommandations.php?semence=<?= $s['id_semence'] ?>"><?= $s['nb_recommandations'] ?> parcelle(s)</a></td>
            <td>
                <a class="action" href="formSemence.php?id=<?= $s['id_semence'] ?>"><?= icone('modifier') ?> Modifier</a>
                <form method="POST" action="supprimerSemence.php" class="en-ligne" onsubmit="return confirm('Supprimer cette semence ?')">
                    <?= champCsrf() ?>
                    <input type="hidden" name="id" value="<?= $s['id_semence'] ?>">
                    <button type="submit" class="action supprimer"><?= icone('supprimer') ?> Supprimer</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
</table>
</div>
<?php require '../layout/bas.php'; ?>
