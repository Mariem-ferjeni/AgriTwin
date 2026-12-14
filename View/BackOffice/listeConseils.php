<?php
// READ (Back Office) : tous les conseils (JOIN catégorie + auteur) + filtres + publication rapide
require_once '../../session.php';
require_once '../../Controller/ConseilAgricoleC.php';
require_once '../../Controller/CategorieConseilC.php';
exigerAdmin();

$cc = new ConseilAgricoleC();
$filtres = [
    'recherche' => trim($_GET['recherche'] ?? ''),
    'categorie' => (int) ($_GET['categorie'] ?? 0),
    'statut'    => $_GET['statut'] ?? ''
];
$liste = $cc->listeConseils($filtres);
$categories = (new CategorieConseilC())->listeCategories();

$compte = ['publié' => 0, 'en attente' => 0, 'refusé' => 0];
foreach ($cc->listeConseils() as $c) {
    $compte[$c['statut']]++;
}

$titre = 'Conseils agricoles';
$pageActive = 'conseils';
require '../layout/back_haut.php';
?>
<div class="entete-section">
    <div>
        <h2>Conseils agricoles</h2>
        <p>Publiez ou refusez les conseils proposés par les agriculteurs, et rédigez ceux de l'équipe AgriTwin.</p>
    </div>
    <a class="bouton" href="formConseil.php"><?= icone('ajouter') ?> Ajouter un conseil</a>
</div>

<div class="stats">
    <div class="stat"><div class="stat-icone"><?= icone('conseil') ?></div>
        <div><strong><?= $compte['publié'] ?></strong><span>Publiés</span></div></div>
    <div class="stat"><div class="stat-icone"><?= icone('calendrier') ?></div>
        <div><strong><a href="listeConseils.php?statut=en+attente"><?= $compte['en attente'] ?></a></strong><span>En attente de validation</span></div></div>
    <div class="stat"><div class="stat-icone"><?= icone('supprimer') ?></div>
        <div><strong><?= $compte['refusé'] ?></strong><span>Refusés</span></div></div>
</div>

<form class="filtres" method="GET">
    <input type="text" name="recherche" value="<?= htmlspecialchars($filtres['recherche']) ?>" placeholder="Rechercher un conseil…">
    <select name="categorie">
        <option value="0">Toutes les catégories</option>
        <?php foreach ($categories as $k): ?>
            <option value="<?= $k['id_categorie_conseil'] ?>" <?= $k['id_categorie_conseil'] == $filtres['categorie'] ? 'selected' : '' ?>><?= htmlspecialchars($k['nom']) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="statut">
        <option value="">Tous les statuts</option>
        <?php foreach (ConseilAgricoleC::STATUTS as $s): ?>
            <option value="<?= htmlspecialchars($s) ?>" <?= $s === $filtres['statut'] ? 'selected' : '' ?>><?= ucfirst(htmlspecialchars($s)) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit">Filtrer</button>
    <?php if ($filtres['recherche'] !== '' || $filtres['categorie'] > 0 || $filtres['statut'] !== ''): ?><a class="action" href="listeConseils.php">Effacer</a><?php endif; ?>
</form>

<div class="tableau">
<table>
    <tr><th>Conseil</th><th>Catégorie</th><th>Auteur</th><th>Statut</th><th>Actions</th></tr>
    <?php if (empty($liste)): ?>
        <tr><td colspan="5" class="vide">Aucun conseil.</td></tr>
    <?php endif; ?>
    <?php foreach ($liste as $c): ?>
        <tr>
            <td><strong><?= htmlspecialchars($c['titre']) ?></strong>
                <span class="sous-texte"><?= htmlspecialchars($c['type_culture'] . ' · ' . $c['saison']) ?></span></td>
            <td><?= htmlspecialchars($c['categorie_nom']) ?></td>
            <td><?= htmlspecialchars($c['auteur_prenom'] . ' ' . $c['auteur_nom']) ?>
                <span class="sous-texte"><?= $c['auteur_role'] === 'admin' ? 'administrateur' : 'agriculteur' ?></span></td>
            <td class="nowrap"><span class="badge <?= ConseilAgricoleC::classeStatut($c['statut']) ?>"><?= $c['statut'] ?></span>
                <span class="sous-texte"><?= $c['date_publication'] ? 'le ' . date('d/m/Y', strtotime($c['date_publication'])) : 'reçu le ' . date('d/m/Y', strtotime($c['date_creation'])) ?></span></td>
            <td>
                <?php foreach (['publié' => 'Publier', 'refusé' => 'Refuser'] as $statut => $libelle): ?>
                    <?php if ($c['statut'] !== $statut): ?>
                        <form method="POST" action="statutConseil.php" class="en-ligne">
                            <?= champCsrf() ?>
                            <input type="hidden" name="id" value="<?= $c['id_conseil'] ?>">
                            <input type="hidden" name="statut" value="<?= $statut ?>">
                            <button type="submit" class="action <?= $statut === 'refusé' ? 'supprimer' : '' ?>"><?= icone($statut === 'publié' ? 'action' : 'retour') ?> <?= $libelle ?></button>
                        </form>
                    <?php endif; ?>
                <?php endforeach; ?>
                <a class="action" href="formConseil.php?id=<?= $c['id_conseil'] ?>"><?= icone('modifier') ?> Modifier</a>
                <form method="POST" action="supprimerConseil.php" class="en-ligne" onsubmit="return confirm('Supprimer ce conseil ?')">
                    <?= champCsrf() ?>
                    <input type="hidden" name="id" value="<?= $c['id_conseil'] ?>">
                    <button type="submit" class="action supprimer" title="Supprimer"><?= icone('supprimer') ?></button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
</table>
</div>
<?php require '../layout/bas.php'; ?>
