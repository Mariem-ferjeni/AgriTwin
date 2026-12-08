<?php
function e($value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Ajouter une action</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<div class="container">

    <h1>Ajouter une action agricole</h1>

    <?php foreach ($errors as $error): ?>
        <div class="error"><?= e($error) ?></div>
    <?php endforeach; ?>

    <form method="POST" enctype="multipart/form-data" class="form-card">

        <label>Nom de l'action</label>
        <input type="text" name="nom_action"
               value="<?= e($values['nom_action']) ?>" required>

        <label>Observation associée</label>
        <select name="id_observation" required>
            <option value="">Choisir une observation</option>
            <?php foreach ($observations as $o): ?>
                <option value="<?= (int)$o['id_observation'] ?>"
                    <?= (int)$values['id_observation'] === (int)$o['id_observation'] ? 'selected' : '' ?>>
                    <?= e($o['titre']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label>Date</label>
        <input type="date" name="date_action"
               value="<?= e($values['date_action']) ?>" required>

        <label>Statut</label>
        <select name="statut">
            <?php foreach (['Planifiee','En cours','Terminee'] as $s): ?>
                <option value="<?= e($s) ?>"
                    <?= $values['statut'] === $s ? 'selected' : '' ?>>
                    <?= e($s) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label>Description</label>
        <textarea name="description" required><?= e($values['description']) ?></textarea>

        <label>Photo de l'action agricole</label>
        <input type="file" name="image"
               accept="image/jpeg,image/png,image/webp">

        <p>Formats acceptés : JPG, PNG et WEBP. Taille maximale : 5 Mo.</p>

        <button class="btn" type="submit">Enregistrer</button>
        <a class="btn secondary" href="index.php?page=actions">Annuler</a>

    </form>

</div>

</body>
</html>
