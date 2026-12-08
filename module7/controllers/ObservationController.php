<?php

class ObservationController
{
    private Observation $model;

    public function __construct(Observation $model)
    {
        $this->model = $model;
    }

    public function index(): void
    {
        $observations = $this->model->all();
        require __DIR__ . '/../views/observations/index.php';
    }

    public function create(): void
    {
        $parcelles = $this->model->parcels();
        $errors = [];

        $values = [
            'titre' => '',
            'type_observation' => 'Maladie',
            'description' => '',
            'date_observation' => date('Y-m-d'),
            'id_parcelle' => '',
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
                        header('Location: index.php?page=observations');
                        exit;
                    } catch (PDOException $e) {
                        $errors[] = 'Erreur MySQL : ' . $e->getMessage();
                    }
                }
            }
        }

        $mode = 'create';
        require __DIR__ . '/../views/observations/ajoute.php';
    }

    public function edit(int $id): void
    {
        $observation = $this->model->find($id);

        if (!$observation) {
            exit('Observation introuvable.');
        }

        $parcelles = $this->model->parcels();
        $errors = [];
        $values = $observation;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $values = array_merge($observation, $this->readForm());
            $errors = $this->validate($values);

            if (empty($errors)) {
                $image = $this->uploadImage();

                if ($image['error'] !== null) {
                    $errors[] = $image['error'];
                } else {
                    $values['image'] = $image['filename'] ?? $observation['image'];

                    try {
                        $this->model->update($id, $values);
                        header('Location: index.php?page=observations');
                        exit;
                    } catch (PDOException $e) {
                        $errors[] = 'Erreur MySQL : ' . $e->getMessage();
                    }
                }
            }
        }

        $mode = 'edit';
        require __DIR__ . '/../views/observations/modifier.php';
    }

    public function show(int $id): void
    {
        $observation = $this->model->find($id);

        if (!$observation) {
            exit('Observation introuvable.');
        }

        require __DIR__ . '/../views/observations/details.php';
    }

    public function delete(int $id): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            exit('Methode non autorisee.');
        }

        $observation = $this->model->find($id);

        if ($observation && !empty($observation['image'])) {
            $path = __DIR__ . '/../public/uploads/observations/' . basename($observation['image']);

            if (is_file($path)) {
                unlink($path);
            }
        }

        $this->model->delete($id);

        header('Location: index.php?page=observations');
        exit;
    }

    private function readForm(): array
    {
        return [
            'titre' => trim($_POST['titre'] ?? ''),
            'type_observation' => trim($_POST['type_observation'] ?? ''),
            'description' => trim($_POST['description'] ?? ''),
            'date_observation' => trim($_POST['date_observation'] ?? ''),
            'id_parcelle' => (int)($_POST['id_parcelle'] ?? 0)
        ];
    }

    private function validate(array $values): array
    {
        $errors = [];

        if ($values['titre'] === '') {
            $errors[] = 'Le titre est obligatoire.';
        }

        if ($values['type_observation'] === '') {
            $errors[] = 'Le type est obligatoire.';
        }

        if ($values['description'] === '') {
            $errors[] = 'La description est obligatoire.';
        }

        if ($values['date_observation'] === '') {
            $errors[] = 'La date est obligatoire.';
        }

        if ($values['id_parcelle'] <= 0) {
            $errors[] = 'Veuillez choisir une parcelle.';
        }

        return $errors;
    }

    private function uploadImage(): array
    {
        if (
            !isset($_FILES['image']) ||
            $_FILES['image']['error'] === UPLOAD_ERR_NO_FILE
        ) {
            return ['filename' => null, 'error' => null];
        }

        if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
            return ['filename' => null, 'error' => 'Erreur pendant l’envoi de la photo.'];
        }

        if ($_FILES['image']['size'] > 5 * 1024 * 1024) {
            return ['filename' => null, 'error' => 'La photo ne doit pas dépasser 5 Mo.'];
        }

        $tmp = $_FILES['image']['tmp_name'];
        $mime = mime_content_type($tmp);

        $allowed = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp'
        ];

        if (!isset($allowed[$mime])) {
            return ['filename' => null, 'error' => 'Format accepté : JPG, PNG ou WEBP.'];
        }

        if (getimagesize($tmp) === false) {
            return ['filename' => null, 'error' => 'Le fichier choisi n’est pas une image valide.'];
        }

        $folder = __DIR__ . '/../public/uploads/observations/';

        if (!is_dir($folder) && !mkdir($folder, 0755, true)) {
            return ['filename' => null, 'error' => 'Impossible de créer le dossier des photos.'];
        }

        $filename = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];

        if (!move_uploaded_file($tmp, $folder . $filename)) {
            return ['filename' => null, 'error' => 'Impossible d’enregistrer la photo.'];
        }

        return ['filename' => $filename, 'error' => null];
    }
}
