<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Session;
use App\Models\ClientAccess;
use DateTimeImmutable;
use DateTimeZone;
use DomainException;
use PDOException;

final class ClientAccessController
{
    private const STATUSES = ['en_attente', 'actif', 'suspendu', 'resilie'];

    public function __construct(private readonly ClientAccess $accesses)
    {
    }

    public function index(): void
    {
        if (Auth::user() === null) {
            header('Location: index.php?action=login', true, 303);
            exit;
        }

        if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'POST'], true)) {
            http_response_code(405);
            header('Allow: GET, POST');
            return;
        }

        $error = Session::consumeFlash('client_access_error');
        $success = Session::consumeFlash('client_access_success');
        $operation = $this->postString('operation');
        $editingId = $this->queryInt('edit');
        $editing = $editingId === null ? null : $this->accesses->find($editingId);
        $form = $editing ?? [
            'id_acces' => '',
            'id_client' => $this->queryInt('client_id') ?? '',
            'id_station' => '',
            'id_equipement_client' => '',
            'nom_acces' => '',
            'adresse_installation' => '',
            'identifiant_routeur' => '',
            'statut' => 'en_attente',
            'date_activation' => '',
            'date_resiliation' => '',
            'notes' => '',
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Session::hasValidCsrfToken($_POST['csrf_token'] ?? null)) {
                http_response_code(403);
                $error = 'Votre session a expiré. Rechargez la page et réessayez.';
            } elseif ($operation === 'delete') {
                try {
                    $this->accesses->delete($this->requiredPostId('id_acces'));
                    Session::flash('client_access_success', 'Accès client supprimé.');
                    $this->redirect('index.php?action=acces-clients');
                } catch (DomainException $exception) {
                    $error = $exception->getMessage();
                } catch (PDOException $exception) {
                    if (($exception->errorInfo[1] ?? null) !== 1451) {
                        throw $exception;
                    }

                    $error = 'Cet accès est lié à un abonnement ou à un historique et ne peut pas être supprimé. Résiliez-le plutôt.';
                }
            } else {
                $form = $this->formData();
                $accessId = $operation === 'update' ? $this->positiveInt($form['id_acces']) : null;
                $errors = $operation === 'update' && $accessId === null
                    ? 'Identifiant d’accès invalide.'
                    : $this->validate($form, $accessId);

                if ($errors !== null) {
                    $error = $errors;
                } else {
                    try {
                        if ($operation === 'update') {
                            $this->accesses->update($accessId, $this->data($form));
                            $success = 'Accès client mis à jour.';
                        } else {
                            $this->accesses->create($this->data($form));
                            $success = 'Accès client enregistré.';
                        }
                        $editing = null;
                        $form['id_acces'] = '';
                        $form['id_station'] = '';
                        $form['id_equipement_client'] = '';
                        $form['nom_acces'] = '';
                        $form['adresse_installation'] = '';
                        $form['identifiant_routeur'] = '';
                        $form['statut'] = 'en_attente';
                        $form['date_activation'] = '';
                        $form['date_resiliation'] = '';
                        $form['notes'] = '';
                        $operation = 'create';
                    } catch (DomainException $exception) {
                        $error = $exception->getMessage();
                    } catch (PDOException $exception) {
                        if (($exception->errorInfo[1] ?? null) !== 1452) {
                            throw $exception;
                        }

                        $error = 'Le client, l’équipement ou la station sélectionné(e) n’existe plus.';
                    }
                }
            }
        }

        $selectedClientId = $this->positiveInt($form['id_client'] ?? null);
        $accesses = $this->accesses->all();
        $clients = $this->accesses->clients($selectedClientId);
        $equipmentAccessId = $editing !== null
            ? (int) $editing['id_acces']
            : ($operation === 'update' ? $this->positiveInt($form['id_acces']) : null);
        $equipment = $this->accesses->equipmentOptions($equipmentAccessId);
        $stations = $this->accesses->stations();

        require __DIR__ . '/../Views/client-access/index.php';
    }

    private function validate(array $form, ?int $accessId): ?string
    {
        $clientId = $this->positiveInt($form['id_client'] ?? null);
        if ($clientId === null || !$this->accesses->clientCanBeAssigned($clientId, $accessId)) {
            return 'Sélectionnez un client actif.';
        }

        $name = trim((string) $form['nom_acces']);
        if ($name === '' || strlen($name) > 120) {
            return 'Saisissez un nom d’accès (120 caractères maximum).';
        }

        if (!in_array($form['statut'], self::STATUSES, true)) {
            return 'Sélectionnez un statut valide.';
        }

        $equipmentId = $this->positiveInt($form['id_equipement_client']);
        if ($form['id_equipement_client'] !== '' && $equipmentId === null) {
            return 'Sélectionnez un équipement client valide.';
        }
        if ($equipmentId !== null && !$this->equipmentIsAvailable($equipmentId, $accessId)) {
            return 'Cet équipement est déjà associé à un autre accès client actif ou n’est plus disponible.';
        }

        $stationId = $this->positiveInt($form['id_station']);
        if ($form['id_station'] !== '' && ($stationId === null || !$this->accesses->stationExists($stationId))) {
            return 'Sélectionnez une station valide.';
        }

        foreach (['adresse_installation' => 255, 'identifiant_routeur' => 100] as $field => $limit) {
            if (strlen((string) $form[$field]) > $limit) {
                return 'Vérifiez l’adresse d’installation et l’identifiant du routeur.';
            }
        }

        $activation = $this->parseDateTime((string) $form['date_activation']);
        $termination = $this->parseDateTime((string) $form['date_resiliation']);
        if ($form['date_activation'] !== '' && $activation === null) {
            return 'Saisissez une date d’activation valide.';
        }
        if ($form['date_resiliation'] !== '' && $termination === null) {
            return 'Saisissez une date de résiliation valide.';
        }
        if ($activation !== null && $termination !== null && $termination < $activation) {
            return 'La date de résiliation ne peut pas précéder la date d’activation.';
        }

        if (strlen((string) $form['notes']) > 65535) {
            return 'Les notes sont trop longues.';
        }

        return null;
    }

    private function equipmentIsAvailable(int $equipmentId, ?int $accessId): bool
    {
        foreach ($this->accesses->equipmentOptions($accessId) as $equipment) {
            if ((int) $equipment['id_equipement'] === $equipmentId) {
                return true;
            }
        }

        return false;
    }

    private function formData(): array
    {
        $fields = [
            'id_acces', 'id_client', 'id_station', 'id_equipement_client', 'nom_acces',
            'adresse_installation', 'identifiant_routeur', 'statut',
            'date_activation', 'date_resiliation', 'notes',
        ];
        $data = [];
        foreach ($fields as $field) {
            $data[$field] = $this->postString($field);
        }

        return $data;
    }

    private function data(array $form): array
    {
        return [
            'id_client' => (int) $form['id_client'],
            'id_station' => $form['id_station'] === '' ? null : (int) $form['id_station'],
            'id_equipement_client' => $form['id_equipement_client'] === ''
                ? null
                : (int) $form['id_equipement_client'],
            'nom_acces' => trim($form['nom_acces']),
            'adresse_installation' => $this->nullable($form['adresse_installation']),
            'identifiant_routeur' => $this->nullable($form['identifiant_routeur']),
            'statut' => $form['statut'],
            'date_activation' => $this->databaseDateTime($form['date_activation']),
            'date_resiliation' => $this->databaseDateTime($form['date_resiliation']),
            'notes' => $this->nullable($form['notes']),
        ];
    }

    private function parseDateTime(string $value): ?DateTimeImmutable
    {
        if ($value === '') {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat(
            '!Y-m-d\TH:i',
            $value,
            new DateTimeZone(date_default_timezone_get())
        );
        $errors = DateTimeImmutable::getLastErrors();

        return $date !== false
            && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))
            ? $date
            : null;
    }

    private function databaseDateTime(string $value): ?string
    {
        $date = $this->parseDateTime($value);

        return $date?->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }

    private function nullable(string $value): ?string
    {
        $value = trim($value);

        return $value === '' ? null : $value;
    }

    private function queryInt(string $key): ?int
    {
        return $this->positiveInt($_GET[$key] ?? null);
    }

    private function requiredPostId(string $key): int
    {
        $id = $this->positiveInt($_POST[$key] ?? null);
        if ($id === null) {
            throw new DomainException('Identifiant invalide.');
        }

        return $id;
    }

    private function positiveInt(mixed $value): ?int
    {
        if (!is_string($value) && !is_int($value)) {
            return null;
        }

        $value = (string) $value;

        return ctype_digit($value) && (int) $value > 0 ? (int) $value : null;
    }

    private function postString(string $key): string
    {
        $value = $_POST[$key] ?? '';

        return is_string($value) ? $value : '';
    }

    private function redirect(string $location): never
    {
        header('Location: ' . $location, true, 303);
        exit;
    }
}
