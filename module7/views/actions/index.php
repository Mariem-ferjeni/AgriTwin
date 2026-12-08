<?php
function e($value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Actions agricoles</title>
    <link rel="stylesheet" href="assets/css/style.css">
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
            <h1>Mes actions agricoles</h1>
            <p>Planifiez et suivez vos interventions.</p>
        </div>

        <a class="btn" href="index.php?page=action-ajouter">
            + Ajouter une action
        </a>
    </section>

    <div class="table-card">
        <table>
            <thead>
                <tr>
                    <th>Action</th>
                    <th>Photo</th>
                    <th>Observation</th>
                    <th>Parcelle</th>
                    <th>Date</th>
                    <th>Statut</th>
                    <th>Description</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>
            <?php if (empty($actions)): ?>
                <tr>
                    <td colspan="8">Aucune action enregistrée.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($actions as $a): ?>
                    <tr>
                        <td><?= e($a['nom_action']) ?></td>

                        <td>
                            <?php if (!empty($a['image'])): ?>
                                <img
                                    src="uploads/actions/<?= e(basename($a['image'])) ?>"
                                    alt="Photo de l'action"
                                    style="width:75px; height:65px; object-fit:cover; border-radius:8px;">
                            <?php else: ?>
                                Aucune photo
                            <?php endif; ?>
                        </td>

                        <td><?= e($a['titre_observation']) ?></td>
                        <td><?= e($a['nom_parcelle']) ?></td>
                        <td><?= e($a['date_action']) ?></td>

                        <td>
                            <span class="status"><?= e($a['statut']) ?></span>
                        </td>

                        <td><?= e($a['description']) ?></td>

                        <td class="actions">
                            <a href="index.php?page=action-details&id=<?= (int)$a['id_action'] ?>">
                                Voir
                            </a>

                            <a href="index.php?page=action-modifier&id=<?= (int)$a['id_action'] ?>">
                                Modifier
                            </a>

                            <form method="POST"
                                  action="index.php?page=action-supprimer&id=<?= (int)$a['id_action'] ?>"
                                  onsubmit="return confirm('Supprimer cette action ?')">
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
