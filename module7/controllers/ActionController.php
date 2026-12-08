<?php

class ActionController
{
    private ActionAgricole $model;

    private const STATUSES = [
        'Planifiee',
        'En cours',
        'Terminee'
    ];

    public function __construct(ActionAgricole $model)
    {
        $this->model = $model;
    }

    public function index(): void
    {
        $actions = $this->model->all();
        require __DIR__ . '/../views/actions/index.php';
    }

    public function create(): void
    {
        $observations = $this->model->observations();
        $errors = [];

        $values = [
            'nom_action' => '',
            'description' => '',
            'date_action' => date('Y-m-d'),
            'statut' => 'Planifiee',
            'id_observation' => '',
            'image' => null
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $values = $this->readForm();
            $errors = $this->validate($values);

            if (empty($errors)) {
                $image = $this->uploadImage();

                if ($image['error'] !== null) {
                    $errors[] = $image['error'];
                } else {
                    $values['image'] = $image['filename'];

                    try {
                        $this->model->create($values);
                        header('Location: index.php?page=actions');
                        exit;
                    } catch (PDOException $e) {
                        $errors[] = 'Erreur MySQL : ' . $e->getMessage();
                    }
                }
            }
        }

        $mode = 'create';
        require __DIR__ . '/../views/actions/ajouter.php';
    }

    public function edit(int $id): void
    {
        $action = $this->model->find($id);

        if (!$action) {
            exit('Action agricole introuvable.');
        }

        $observations = $this->model->observations();
        $errors = [];
        $values = $action;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $values = array_merge($action, $this->readForm());
            $errors = $this->validate($values);

            if (empty($errors)) {
                $image = $this->uploadImage();

                if ($image['error'] !== null) {
                    $errors[] = $image['error'];
                } else {
                    $values['image'] = $image['filename'] ?? $action['image'];

                    try {
                        $this->model->update($id, $values);
                        header('Location: index.php?page=actions');
                        exit;
                    } catch (PDOException $e) {
                        $errors[] = 'Erreur MySQL : ' . $e->getMessage();
                    }
                }
            }
        }

        $mode = 'edit';
        require __DIR__ . '/../views/actions/modifier.php';
    }

    public function show(int $id): void
    {
        $action = $this->model->find($id);

        if (!$action) {
            exit('Action introuvable.');
        }

        require __DIR__ . '/../views/actions/details.php';
    }

    public function delete(int $id): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            exit('Methode non autorisee.');
        }

        $action = $this->model->find($id);

        if ($action && !empty($action['image'])) {
            $path = __DIR__ . '/../public/uploads/actions/' . basename($action['image']);

            if (is_file($path)) {
                unlink($path);
            }
        }

        $this->model->delete($id);

        header('Location: index.php?page=actions');
        exit;
    }

    public function status(int $id): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            exit('Methode non autorisee.');
        }

        $status = $_POST['statut'] ?? '';

        if (in_array($status, self::STATUSES, true)) {
            $this->model->updateStatus($id, $status);
        }

        header('Location: index.php?page=actions');
        exit;
    }

    private function readForm(): array
    {
        return [
            'nom_action' => trim($_POST['nom_action'] ?? ''),
            'description' => trim($_POST['description'] ?? ''),
            'date_action' => trim($_POST['date_action'] ?? ''),
            'statut' => trim($_POST['statut'] ?? ''),
            'id_observation' => (int)($_POST['id_observation'] ?? 0)
        ];
    }

    private function validate(array $values): array
    {
        $errors = [];

        if ($values['nom_action'] === '') {
            $errors[] = 'Le nom de l action est obligatoire.';
        }

        if ($values['description'] === '') {
            $errors[] = 'La description est obligatoire.';
        }

        if ($values['date_action'] === '') {
            $errors[] = 'La date est obligatoire.';
        }

        if (!in_array($values['statut'], self::STATUSES, true)) {
            $errors[] = 'Le statut est invalide.';
        }

        if ($values['id_observation'] <= 0) {
            $errors[] = 'Veuillez choisir une observation.';
        }

        return $errors;
    }

    private function uploadImage(): array
    {
        if (!isset($_FILES['image']) ||
            $_FILES['image']['error'] === UPLOAD_ERR_NO_FILE) {
            return ['filename' => null, 'error' => null];
        }

        if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
            return ['filename' => null, 'error' => 'Erreur pendant l envoi de la photo.'];
        }

        if ($_FILES['image']['size'] > 5 * 1024 * 1024) {
            return ['filename' => null, 'error' => 'La photo ne doit pas depasser 5 Mo.'];
        }

        $tmp = $_FILES['image']['tmp_name'];
        $mime = mime_content_type($tmp);

        $allowed = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp'
        ];

        if (!isset($allowed[$mime]) || getimagesize($tmp) === false) {
            return ['filename' => null, 'error' => 'Choisissez une image JPG, PNG ou WEBP valide.'];
        }

        $folder = __DIR__ . '/../public/uploads/actions/';

        if (!is_dir($folder) && !mkdir($folder, 0755, true)) {
            return ['filename' => null, 'error' => 'Impossible de creer le dossier des photos.'];
        }

        $filename = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];

        if (!move_uploaded_file($tmp, $folder . $filename)) {
            return ['filename' => null, 'error' => 'Impossible d enregistrer la photo.'];
        }

        return ['filename' => $filename, 'error' => null];
    }
}
