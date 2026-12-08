<?php
function e($value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Détails de l'observation</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<div class="container">

    <h1>Détails de l'observation</h1>

    <div class="form-card">

        <h2><?= e($observation['titre']) ?></h2>

        <p>
            <strong>Type :</strong>
            <?= e($observation['type_observation']) ?>
        </p>

        <p>
            <strong>Date :</strong>
            <?= e($observation['date_observation']) ?>
        </p>

        <p>
            <strong>Parcelle :</strong>
            <?= (int)$observation['id_parcelle'] ?>
        </p>

        <p>
            <strong>Description :</strong>
            <?= nl2br(e($observation['description'])) ?>
        </p>

        <div>
            <strong>Photo :</strong>

            <?php if (!empty($observation['image'])): ?>
                <br><br>
                <img
                    src="uploads/observations/<?= e($observation['image']) ?>"
                    alt="Photo de l'observation"
                    style="max-width:100%; width:400px; height:auto; border-radius:10px;">
            <?php else: ?>
                <p>Aucune photo disponible.</p>
            <?php endif; ?>
        </div>

        <br>

        <a href="index.php?page=observation-modifier&id=<?= (int)$observation['id_observation'] ?>"
           class="btn">Modifier</a>

        <a href="index.php?page=observations"
           class="btn secondary">Retour</a>

    </div>

</div>

</body>
</html>
