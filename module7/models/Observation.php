<?php

class Observation
{
    private PDO $connexion;

    public function __construct(PDO $connexion)
    {
        $this->connexion = $connexion;
    }

    public function all(): array
    {
        $sql = "SELECT o.*, p.nom AS nom_parcelle
                FROM observation o
                LEFT JOIN parcelle p ON o.id_parcelle = p.id_parcelle
                ORDER BY o.date_observation DESC";

        return $this->connexion->query($sql)->fetchAll();
    }

    public function parcels(): array
    {
        $sql = "SELECT id_parcelle, nom FROM parcelle ORDER BY nom";
        return $this->connexion->query($sql)->fetchAll();
    }

    public function create(array $data): bool
    {
        $sql = "INSERT INTO observation
                (titre, type_observation, description,
                 date_observation, id_parcelle, image)
                VALUES
                (:titre, :type_observation, :description,
                 :date_observation, :id_parcelle, :image)";

        $stmt = $this->connexion->prepare($sql);
        return $stmt->execute($data);
    }

    public function find(int $id): array|false
    {
        $stmt = $this->connexion->prepare(
            "SELECT * FROM observation WHERE id_observation = :id"
        );

        $stmt->execute(['id' => $id]);

        return $stmt->fetch();
    }

    public function update(int $id, array $data): bool
    {
        $sql = "UPDATE observation
                SET titre = :titre,
                    type_observation = :type_observation,
                    description = :description,
                    date_observation = :date_observation,
                    id_parcelle = :id_parcelle,
                    image = :image
                WHERE id_observation = :id";

        $data['id'] = $id;

        $stmt = $this->connexion->prepare($sql);

        return $stmt->execute($data);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->connexion->prepare(
            "DELETE FROM observation WHERE id_observation = :id"
        );

        return $stmt->execute(['id' => $id]);
    }
}
