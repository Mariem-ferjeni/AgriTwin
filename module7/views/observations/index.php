<?php
function e($value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Mes observations - AgriTwin</title>
    <link rel="stylesheet" href="assets/css/style.css">

    <style>
        .observation-photo {
            width: 75px;
            height: 65px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid #ddd;
        }

        .no-photo {
            color: #888;
            font-size: 12px;
        }
    </style>
</head>
<body>

<div class="container">

    <header class="header">
        <h2>AgriTwin</h2>
        <nav>
            <a href="index.php?page=observations">Observations</a>
            <a href="index.php?page=actions">Actions agricoles</a>
        </nav>
    </header>

    <section class="page-title">
        <div>
            <h1>Mes observations</h1>
            <p>Suivi et gestion des observations agricoles</p>
        </div>

        <a class="btn" href="index.php?page=observation-ajouter">
            + Ajouter une observation
        </a>
    </section>

    <div class="table-card">
        <table>
            <thead>
                <tr>
                    <th>Titre</th>
                    <th>Type</th>
                    <th>Parcelle</th>
                    <th>Photo</th>
                    <th>Date</th>
                    <th>Description</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>
            <?php if (empty($observations)): ?>
                <tr>
                    <td colspan="7">Aucune observation enregistree.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($observations as $o): ?>
                    <tr>
                        <td><?= e($o['titre']) ?></td>
                        <td><?= e($o['type_observation']) ?></td>
                        <td><?= e($o['nom_parcelle']) ?></td>

                        <td>
                            <?php if (!empty($o['image'])): ?>
                                <img
                                    class="observation-photo"
                                    src="uploads/observations/<?= e($o['image']) ?>"
                                    alt="Photo de <?= e($o['titre']) ?>">
                            <?php else: ?>
                                <span class="no-photo">Aucune photo</span>
                            <?php endif; ?>
                        </td>

                        <td><?= e($o['date_observation']) ?></td>
                        <td><?= e($o['description']) ?></td>

                        <td class="actions">

                            <a href="index.php?page=observation-details&id=<?= (int)$o['id_observation'] ?>">
                                Voir
                            </a>

                            <a href="index.php?page=observation-modifier&id=<?= (int)$o['id_observation'] ?>">
                                Modifier
                            </a>

                            <form method="POST"
                                  action="index.php?page=observation-supprimer&id=<?= (int)$o['id_observation'] ?>"
                                  onsubmit="return confirm('Supprimer cette observation ?')">

                                <button class="delete-btn" type="submit">
                                    Supprimer
                                </button>

                            </form>

                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

</div>

<script src="assets/js/app.js"></script>
</body>
</html>
