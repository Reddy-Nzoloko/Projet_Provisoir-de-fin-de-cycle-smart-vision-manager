<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

final class Equipment
{
    public function __construct(private readonly PDO $connection)
    {
    }

    public function all(): array
    {
        $statement = $this->connection->query(
            'SELECT e.*, a.nom_equipement AS nom_antenne_ptp
             FROM equipements e
             LEFT JOIN equipements a ON a.id_equipement = e.id_antenne_ptp
             ORDER BY e.date_creation DESC'
        );

        return $statement->fetchAll();
    }

    public function ptpAntennas(?int $excludeId = null): array
    {
        $sql = "SELECT id_equipement, nom_equipement
                FROM equipements
                WHERE type_equipement = 'antenne_ptp'";
        $parameters = [];

        if ($excludeId !== null) {
            $sql .= ' AND id_equipement <> :exclude_id';
            $parameters['exclude_id'] = $excludeId;
        }

        $sql .= ' ORDER BY nom_equipement';
        $statement = $this->connection->prepare($sql);
        $statement->execute($parameters);

        return $statement->fetchAll();
    }

    public function isPtpAntenna(int $id): bool
    {
        $statement = $this->connection->prepare(
            "SELECT 1 FROM equipements
             WHERE id_equipement = :id AND type_equipement = 'antenne_ptp'"
        );
        $statement->execute(['id' => $id]);

        return $statement->fetchColumn() !== false;
    }

    public function find(int $id): ?array
    {
        $statement = $this->connection->prepare('SELECT * FROM equipements WHERE id_equipement = :id');
        $statement->execute(['id' => $id]);
        $equipment = $statement->fetch();

        return $equipment ?: null;
    }

    public function create(array $data): void
    {
        $statement = $this->connection->prepare(
            "INSERT INTO equipements
             (id_antenne_ptp, nom_equipement, code_equipement, type_equipement, modele,
              adresse_ip_gestion, masque_sous_reseau, role_equipement, statut, date_installation, notes)
             VALUES
             (:id_antenne_ptp, :nom_equipement, :code_equipement, :type_equipement, :modele,
              :adresse_ip_gestion, :masque_sous_reseau, :role_equipement, :statut, :date_installation, :notes)"
        );
        $statement->execute($data);
    }

    public function update(int $id, array $data): void
    {
        $statement = $this->connection->prepare(
            'UPDATE equipements SET
             id_antenne_ptp = :id_antenne_ptp,
             nom_equipement = :nom_equipement,
             code_equipement = :code_equipement,
             type_equipement = :type_equipement,
             modele = :modele,
             adresse_ip_gestion = :adresse_ip_gestion,
             masque_sous_reseau = :masque_sous_reseau,
             role_equipement = :role_equipement,
             statut = :statut,
             date_installation = :date_installation,
             notes = :notes
             WHERE id_equipement = :id'
        );
        $statement->execute($data + ['id' => $id]);
    }

    public function delete(int $id): void
    {
        $statement = $this->connection->prepare('DELETE FROM equipements WHERE id_equipement = :id');
        $statement->execute(['id' => $id]);
    }
}
