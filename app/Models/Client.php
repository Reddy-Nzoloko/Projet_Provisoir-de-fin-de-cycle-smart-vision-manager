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
            'SELECT c.*, u.nom_complet AS nom_createur,
                    (cc.id_client IS NOT NULL) AS compte_client_configure
             FROM clients c
             LEFT JOIN utilisateurs u ON u.id_utilisateur = c.cree_par
             LEFT JOIN comptes_clients cc ON cc.id_client = c.id_client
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

    public function create(array $data, ?string $passwordHash = null): void
    {
        $this->connection->beginTransaction();

        try {
            $statement = $this->connection->prepare(
                'INSERT INTO clients
                 (code_client, nom, postnom, prenom, telephone, email, adresse, reference_piece, statut, notes, cree_par)
                 VALUES
                 (:code_client, :nom, :postnom, :prenom, :telephone, :email, :adresse, :reference_piece, :statut, :notes, :cree_par)'
            );
            $statement->execute($data);

            if ($passwordHash !== null) {
                $this->savePassword((int) $this->connection->lastInsertId(), $passwordHash);
            }

            $this->connection->commit();
        } catch (\Throwable $exception) {
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            throw $exception;
        }
    }

    public function update(int $id, array $data, ?string $passwordHash = null): void
    {
        unset($data['cree_par']);

        $this->connection->beginTransaction();

        try {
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

            if ($passwordHash !== null) {
                $this->savePassword($id, $passwordHash);
            }

            $this->connection->commit();
        } catch (\Throwable $exception) {
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            throw $exception;
        }
    }

    public function delete(int $id): void
    {
        $statement = $this->connection->prepare('DELETE FROM clients WHERE id_client = :id');
        $statement->execute(['id' => $id]);
    }

    public function authenticate(string $code, string $password): ?array
    {
        $statement = $this->connection->prepare(
            "SELECT c.id_client, c.code_client,
                    TRIM(CONCAT_WS(' ', c.prenom, c.nom, c.postnom)) AS nom_complet,
                    cc.mot_de_passe, cc.password_change_required
             FROM comptes_clients cc
             INNER JOIN clients c ON c.id_client = cc.id_client
             WHERE c.code_client = :code AND c.statut = 'actif'
             LIMIT 1"
        );
        $statement->execute(['code' => $code]);
        $client = $statement->fetch();

        if (!$client || !password_verify($password, $client['mot_de_passe'])) {
            return null;
        }

        unset($client['mot_de_passe']);

        return $client;
    }

    public function portalProfile(int $id): ?array
    {
        $statement = $this->connection->prepare(
            "SELECT c.id_client, c.code_client, c.nom, c.postnom, c.prenom,
                    c.telephone, c.email, c.adresse, cc.password_change_required,
                    TRIM(CONCAT_WS(' ', c.prenom, c.nom, c.postnom)) AS nom_complet
             FROM clients c
             INNER JOIN comptes_clients cc ON cc.id_client = c.id_client
             WHERE c.id_client = :id AND c.statut = 'actif'
             LIMIT 1"
        );
        $statement->execute(['id' => $id]);
        $client = $statement->fetch();

        return $client ?: null;
    }

    public function updatePortalProfile(int $clientId, array $data): void
    {
        $statement = $this->connection->prepare(
            "UPDATE clients
             SET nom = :nom,
                 postnom = :postnom,
                 prenom = :prenom,
                 telephone = :telephone,
                 email = :email,
                 adresse = :adresse
             WHERE id_client = :client_id AND statut = 'actif'"
        );
        $statement->execute($data + ['client_id' => $clientId]);
    }

    public function updatePortalPassword(int $clientId, string $currentPassword, string $newPassword): bool
    {
        $this->connection->beginTransaction();

        try {
            $statement = $this->connection->prepare(
                'SELECT mot_de_passe
                 FROM comptes_clients
                 WHERE id_client = :client_id
                 FOR UPDATE'
            );
            $statement->execute(['client_id' => $clientId]);
            $passwordHash = $statement->fetchColumn();

            if (!is_string($passwordHash) || !password_verify($currentPassword, $passwordHash)) {
                $this->connection->rollBack();
                return false;
            }

            $update = $this->connection->prepare(
                'UPDATE comptes_clients
                 SET mot_de_passe = :password_hash,
                     password_change_required = 0,
                     date_modification = CURRENT_TIMESTAMP
                 WHERE id_client = :client_id'
            );
            $update->execute([
                'password_hash' => password_hash($newPassword, PASSWORD_DEFAULT),
                'client_id' => $clientId,
            ]);
            $this->connection->commit();

            return true;
        } catch (\Throwable $exception) {
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            throw $exception;
        }
    }

    public function portalSubscriptions(int $clientId): array
    {
        $statement = $this->connection->prepare(
            'SELECT a.id_abonnement, a.date_debut, a.date_fin, a.statut,
                    a.prix_applique, a.devise, f.nom_forfait, ac.nom_acces
             FROM abonnements a
             INNER JOIN acces_clients ac ON ac.id_acces = a.id_acces
             INNER JOIN forfaits f ON f.id_forfait = a.id_forfait
             WHERE ac.id_client = :client_id
             ORDER BY a.date_debut DESC'
        );
        $statement->execute(['client_id' => $clientId]);

        return $statement->fetchAll();
    }

    public function portalConsumption(int $clientId): array
    {
        $statement = $this->connection->prepare(
            'SELECT cj.date_consommation,
                    SUM(cj.octets_recus) AS octets_recus,
                    SUM(cj.octets_envoyes) AS octets_envoyes,
                    SUM(cj.nombre_mesures) AS nombre_mesures,
                    MIN(cj.donnees_completes) AS donnees_completes,
                    MAX(cj.date_calcul) AS date_calcul
             FROM consommations_journalieres cj
             INNER JOIN abonnements a ON a.id_abonnement = cj.id_abonnement
             INNER JOIN acces_clients ac ON ac.id_acces = a.id_acces
             WHERE ac.id_client = :client_id
               AND cj.date_consommation >= DATE_SUB(CURRENT_DATE, INTERVAL 29 DAY)
               AND cj.date_consommation <= CURRENT_DATE
             GROUP BY cj.date_consommation
             ORDER BY cj.date_consommation DESC'
        );
        $statement->execute(['client_id' => $clientId]);

        return $statement->fetchAll();
    }

    private function savePassword(int $clientId, string $passwordHash): void
    {
        $statement = $this->connection->prepare(
            'INSERT INTO comptes_clients (id_client, mot_de_passe, password_change_required)
             VALUES (:client_id, :password_hash, 1)
             ON DUPLICATE KEY UPDATE
                 mot_de_passe = VALUES(mot_de_passe),
                 password_change_required = 1,
                 date_modification = CURRENT_TIMESTAMP'
        );
        $statement->execute([
            'client_id' => $clientId,
            'password_hash' => $passwordHash,
        ]);
    }
}
