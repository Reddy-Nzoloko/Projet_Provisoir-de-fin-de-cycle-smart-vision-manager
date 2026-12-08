<?php

declare(strict_types=1);

namespace App\Models;

use DomainException;
use PDO;
use Throwable;

final class ClientAccess
{
    public function __construct(private readonly PDO $connection)
    {
    }

    public function all(): array
    {
        $statement = $this->connection->query(
            'SELECT a.*, c.code_client, c.nom, c.postnom, c.prenom,
                    e.nom_equipement, e.code_equipement,
                    s.nom_station, s.code_station
             FROM acces_clients a
             INNER JOIN clients c ON c.id_client = a.id_client
             LEFT JOIN equipements e ON e.id_equipement = a.id_equipement_client
             LEFT JOIN stations s ON s.id_station = a.id_station
             ORDER BY a.date_creation DESC'
        );

        return $statement->fetchAll();
    }

    public function find(int $id): ?array
    {
        $statement = $this->connection->prepare('SELECT * FROM acces_clients WHERE id_acces = :id');
        $statement->execute(['id' => $id]);
        $access = $statement->fetch();

        return $access ?: null;
    }

    public function clients(?int $selectedId = null): array
    {
        $sql = "SELECT id_client, code_client, nom, postnom, prenom
                FROM clients
                WHERE statut = 'actif'";
        $parameters = [];

        if ($selectedId !== null) {
            $sql .= ' OR id_client = :selected_id';
            $parameters['selected_id'] = $selectedId;
        }

        $sql .= ' ORDER BY nom, prenom, postnom';
        $statement = $this->connection->prepare($sql);
        $statement->execute($parameters);

        return $statement->fetchAll();
    }

    public function equipmentOptions(?int $accessId = null): array
    {
        $current = $accessId === null ? null : $this->find($accessId);
        $currentEquipmentId = $current === null || $current['id_equipement_client'] === null
            ? null
            : (int) $current['id_equipement_client'];

        $sql = "SELECT e.id_equipement, e.nom_equipement, e.code_equipement,
                       e.type_equipement, e.statut
                FROM equipements e
                WHERE (e.statut <> 'retire'";
        $parameters = [];

        if ($currentEquipmentId !== null) {
            $sql .= ' OR e.id_equipement = :current_equipment_id';
            $parameters['current_equipment_id'] = $currentEquipmentId;
        }

        $sql .= ') AND NOT EXISTS (
                    SELECT 1
                    FROM acces_clients assigned
                    WHERE assigned.id_equipement_client = e.id_equipement
                      AND assigned.statut IN (\'en_attente\', \'actif\', \'suspendu\')';

        if ($accessId !== null) {
            $sql .= ' AND assigned.id_acces <> :access_id';
            $parameters['access_id'] = $accessId;
        }

        $sql .= ')
                 ORDER BY e.nom_equipement';
        $statement = $this->connection->prepare($sql);
        $statement->execute($parameters);

        return $statement->fetchAll();
    }

    public function stations(): array
    {
        $statement = $this->connection->query(
            'SELECT id_station, nom_station, code_station
             FROM stations
             ORDER BY nom_station'
        );

        return $statement->fetchAll();
    }

    public function clientCanBeAssigned(int $clientId, ?int $accessId = null): bool
    {
        $sql = "SELECT 1
                FROM clients c
                WHERE c.id_client = :client_id
                  AND c.statut = 'actif'";
        $parameters = ['client_id' => $clientId];

        if ($accessId !== null) {
            $sql = "SELECT 1
                    FROM clients c
                    WHERE c.id_client = :client_id
                      AND (
                          c.statut = 'actif'
                          OR (
                              c.statut <> 'archive'
                              AND EXISTS (
                                  SELECT 1 FROM acces_clients a
                                  WHERE a.id_acces = :access_id AND a.id_client = c.id_client
                              )
                          )
                      )";
            $parameters['access_id'] = $accessId;
        }

        $statement = $this->connection->prepare($sql);
        $statement->execute($parameters);

        return $statement->fetchColumn() !== false;
    }

    public function stationExists(int $stationId): bool
    {
        $statement = $this->connection->prepare('SELECT 1 FROM stations WHERE id_station = :id');
        $statement->execute(['id' => $stationId]);

        return $statement->fetchColumn() !== false;
    }

    public function create(array $data): void
    {
        $this->connection->beginTransaction();

        try {
            $this->lockEquipment($data['id_equipement_client'], null);
            $statement = $this->connection->prepare(
                'INSERT INTO acces_clients
                 (id_client, id_station, id_equipement_client, nom_acces, adresse_installation,
                  identifiant_routeur, statut, date_activation, date_resiliation, notes)
                 VALUES
                 (:id_client, :id_station, :id_equipement_client, :nom_acces, :adresse_installation,
                  :identifiant_routeur, :statut, :date_activation, :date_resiliation, :notes)'
            );
            $statement->execute($data);
            $this->connection->commit();
        } catch (Throwable $exception) {
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            throw $exception;
        }
    }

    public function update(int $id, array $data): void
    {
        $this->connection->beginTransaction();

        try {
            $lock = $this->connection->prepare(
                'SELECT id_acces FROM acces_clients WHERE id_acces = :id FOR UPDATE'
            );
            $lock->execute(['id' => $id]);
            if ($lock->fetchColumn() === false) {
                throw new DomainException('Cet accès client n’existe plus.');
            }

            $this->lockEquipment($data['id_equipement_client'], $id);
            $statement = $this->connection->prepare(
                'UPDATE acces_clients SET
                 id_client = :id_client,
                 id_station = :id_station,
                 id_equipement_client = :id_equipement_client,
                 nom_acces = :nom_acces,
                 adresse_installation = :adresse_installation,
                 identifiant_routeur = :identifiant_routeur,
                 statut = :statut,
                 date_activation = :date_activation,
                 date_resiliation = :date_resiliation,
                 notes = :notes
                 WHERE id_acces = :id'
            );
            $statement->execute($data + ['id' => $id]);
            $this->connection->commit();
        } catch (Throwable $exception) {
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            throw $exception;
        }
    }

    public function delete(int $id): void
    {
        $statement = $this->connection->prepare('DELETE FROM acces_clients WHERE id_acces = :id');
        $statement->execute(['id' => $id]);
    }

    private function lockEquipment(mixed $equipmentId, ?int $accessId): void
    {
        if ($equipmentId === null) {
            return;
        }

        $lock = $this->connection->prepare(
            'SELECT id_equipement FROM equipements WHERE id_equipement = :id FOR UPDATE'
        );
        $lock->execute(['id' => $equipmentId]);
        if ($lock->fetchColumn() === false) {
            throw new DomainException('L’équipement sélectionné n’existe plus.');
        }

        $sql = "SELECT id_acces
                FROM acces_clients
                WHERE id_equipement_client = :equipment_id
                  AND statut IN ('en_attente', 'actif', 'suspendu')";
        $parameters = ['equipment_id' => $equipmentId];

        if ($accessId !== null) {
            $sql .= ' AND id_acces <> :access_id';
            $parameters['access_id'] = $accessId;
        }

        $sql .= ' LIMIT 1 FOR UPDATE';
        $assigned = $this->connection->prepare($sql);
        $assigned->execute($parameters);

        if ($assigned->fetchColumn() !== false) {
            throw new DomainException('Cet équipement est déjà associé à un autre accès client actif.');
        }
    }
}
