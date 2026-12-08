<?php

class ActionAgricole
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function all(): array
    {
        $sql = "SELECT a.*,
                       o.titre AS titre_observation,
                       p.nom AS nom_parcelle
                FROM action_agricole a
                INNER JOIN observation o
                    ON o.id_observation = a.id_observation
                INNER JOIN parcelle p
                    ON p.id_parcelle = o.id_parcelle
                ORDER BY a.date_action DESC";

        return $this->db->query($sql)->fetchAll();
    }

    public function find(int $id): ?array
    {
        $sql = "SELECT a.*,
                       o.titre AS titre_observation,
                       p.nom AS nom_parcelle
                FROM action_agricole a
                INNER JOIN observation o
                    ON o.id_observation = a.id_observation
                INNER JOIN parcelle p
                    ON p.id_parcelle = o.id_parcelle
                WHERE a.id_action = ?";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id]);

        return $stmt->fetch() ?: null;
    }

    public function create(array $data): bool
    {
        $sql = "INSERT INTO action_agricole
                (nom_action, description, date_action,
                 statut, id_observation, image)
                VALUES (?, ?, ?, ?, ?, ?)";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            $data['nom_action'],
            $data['description'],
            $data['date_action'],
            $data['statut'],
            $data['id_observation'],
            $data['image']
        ]);
    }

    public function update(int $id, array $data): bool
    {
        $sql = "UPDATE action_agricole
                SET nom_action = ?,
                    description = ?,
                    date_action = ?,
                    statut = ?,
                    id_observation = ?,
                    image = ?
                WHERE id_action = ?";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            $data['nom_action'],
            $data['description'],
            $data['date_action'],
            $data['statut'],
            $data['id_observation'],
            $data['image'],
            $id
        ]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare(
            "DELETE FROM action_agricole WHERE id_action = ?"
        );

        return $stmt->execute([$id]);
    }

    public function observations(): array
    {
        $sql = "SELECT id_observation, titre
                FROM observation
                ORDER BY date_observation DESC";

        return $this->db->query($sql)->fetchAll();
    }

    public function updateStatus(int $id, string $status): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE action_agricole SET statut = ? WHERE id_action = ?"
        );

        return $stmt->execute([$status, $id]);
    }
}
