<?php
function e($value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Ajouter une observation</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<div class="container">

    <h1>Ajouter une observation</h1>
    <p>Enregistrer une nouvelle observation agricole.</p>

    <?php foreach ($errors as $error): ?>
        <div class="error"><?= e($error) ?></div>
    <?php endforeach; ?>

    <form method="POST" enctype="multipart/form-data" class="form-card">

        <label>Titre</label>
        <input type="text" name="titre"
               maxlength="150"
               value="<?= e($values['titre']) ?>" required>

        <label>Type d'observation</label>
        <select name="type_observation" required>
            <option value="">Choisir un type</option>
            <?php foreach (['Maladie','Secheresse','Croissance','Sol','Ravageurs','Irrigation','Autre'] as $type): ?>
                <option value="<?= e($type) ?>"
                    <?= $values['type_observation'] === $type ? 'selected' : '' ?>>
                    <?= e($type) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label>Parcelle</label>
        <select name="id_parcelle" required>
            <option value="">Choisir une parcelle</option>
            <?php foreach ($parcelles as $p): ?>
                <option value="<?= (int)$p['id_parcelle'] ?>"
                    <?= (int)$values['id_parcelle'] === (int)$p['id_parcelle'] ? 'selected' : '' ?>>
                    <?= e($p['nom']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label>Date</label>
        <input type="date" name="date_observation"
               value="<?= e($values['date_observation']) ?>" required>

        <label>Description</label>
        <textarea name="description" required><?= e($values['description']) ?></textarea>

        <label>Photo de l'observation</label>
        <input type="file" name="image"
               accept="image/jpeg,image/png,image/webp">

        <p>Formats acceptés : JPG, PNG et WEBP. Taille maximale : 5 Mo.</p>

        <button type="submit" class="btn">Enregistrer</button>
        <a href="index.php?page=observations" class="btn secondary">Annuler</a>

    </form>

</div>
</body>
</html>
