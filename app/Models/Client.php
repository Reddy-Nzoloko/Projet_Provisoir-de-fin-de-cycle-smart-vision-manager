<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

final class Client
{
    public function __construct(private readonly PDO $connection)
    {
    }

    public function all(): array
    {
        $statement = $this->connection->query(
            'SELECT c.*, u.nom_complet AS nom_createur
             FROM clients c
             LEFT JOIN utilisateurs u ON u.id_utilisateur = c.cree_par
             ORDER BY c.date_creation DESC'
        );

        return $statement->fetchAll();
    }

    public function find(int $id): ?array
    {
        $statement = $this->connection->prepare('SELECT * FROM clients WHERE id_client = :id');
        $statement->execute(['id' => $id]);
        $client = $statement->fetch();

        return $client ?: null;
    }

    public function create(array $data): void
    {
        $statement = $this->connection->prepare(
            'INSERT INTO clients
             (code_client, nom, postnom, prenom, telephone, email, adresse, reference_piece, statut, notes, cree_par)
             VALUES
             (:code_client, :nom, :postnom, :prenom, :telephone, :email, :adresse, :reference_piece, :statut, :notes, :cree_par)'
        );
        $statement->execute($data);
    }

    public function update(int $id, array $data): void
    {
        unset($data['cree_par']);

        $statement = $this->connection->prepare(
            'UPDATE clients SET
             code_client = :code_client,
             nom = :nom,
             postnom = :postnom,
             prenom = :prenom,
             telephone = :telephone,
             email = :email,
             adresse = :adresse,
             reference_piece = :reference_piece,
             statut = :statut,
             notes = :notes
             WHERE id_client = :id'
        );
        $statement->execute($data + ['id' => $id]);
    }

    public function delete(int $id): void
    {
        $statement = $this->connection->prepare('DELETE FROM clients WHERE id_client = :id');
        $statement->execute(['id' => $id]);
    }
}
