<?php
function e($value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Détails de l'action</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<div class="container">

    <h1>Détails de l'action agricole</h1>

    <div class="table-card">

        <p><strong>Nom de l'action :</strong>
            <?= e($action['nom_action']) ?>
        </p>

        <p><strong>Observation associée :</strong>
            <?= e($action['titre_observation']) ?>
        </p>

        <p><strong>Parcelle :</strong>
            <?= e($action['nom_parcelle']) ?>
        </p>

        <p><strong>Date :</strong>
            <?= e($action['date_action']) ?>
        </p>

        <p><strong>Statut :</strong>
            <?= e($action['statut']) ?>
        </p>

        <p><strong>Description :</strong>
            <?= nl2br(e($action['description'])) ?>
        </p>

        <?php if (!empty($action['image'])): ?>
            <p><strong>Photo de l'action :</strong></p>
            <img
                src="uploads/actions/<?= e(basename($action['image'])) ?>"
                alt="Photo de l'action agricole"
                style="max-width:350px; max-height:300px; object-fit:contain; display:block; margin:15px 0;">
        <?php else: ?>
            <p><strong>Photo :</strong> Aucune photo disponible.</p>
        <?php endif; ?>

        <a class="btn" href="index.php?page=actions">
            Retour aux actions
        </a>

    </div>

</div>

</body>
</html>
