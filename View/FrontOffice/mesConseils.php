<?php
// READ (Front Office) : les conseils rédigés par l'agriculteur connecté, avec leur statut de validation
require_once '../../session.php';
require_once '../../Controller/ConseilAgricoleC.php';
exigerAgriculteur();

$liste = (new ConseilAgricoleC())->listeConseils(['auteur' => $_SESSION['id']]);     // règle CO4 : seulement SES conseils

$titre = 'Mes conseils';
$pageActive = 'conseils';
require '../layout/front_haut.php';
?>
<a class="action" href="conseils.php"><?= icone('retour') ?> Tous les conseils</a>

<div class="entete-section">
    <div>
        <h2>Mes conseils</h2>
        <p>Vos conseils sont publiés après validation par l'administrateur. Une modification les remet en attente.</p>
    </div>
    <a class="bouton" href="formConseil.php"><?= icone('ajouter') ?> Proposer un conseil</a>
</div>

<div class="tableau">
<table>
    <tr><th>Conseil</th><th>Catégorie</th><th>Culture / saison</th><th>Statut</th><th>Actions</th></tr>
    <?php if (empty($liste)): ?>
        <tr><td colspan="5" class="vide">Vous n'avez encore proposé aucun conseil.</td></tr>
    <?php endif; ?>
    <?php foreach ($liste as $c): ?>
        <tr>
            <td><strong><?= htmlspecialchars($c['titre']) ?></strong>
                <span class="sous-texte">rédigé le <?= date('d/m/Y', strtotime($c['date_creation'])) ?></span></td>
            <td><?= htmlspecialchars($c['categorie_nom']) ?></td>
            <td><?= htmlspecialchars($c['type_culture']) ?><span class="sous-texte"><?= htmlspecialchars($c['saison']) ?></span></td>
            <td><span class="badge <?= ConseilAgricoleC::classeStatut($c['statut']) ?>"><?= $c['statut'] ?></span></td>
            <td>
                <a class="action" href="conseil.php?id=<?= $c['id_conseil'] ?>"><?= icone('voir') ?></a>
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
