<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Session;
use App\Models\Client;
use PDOException;

final class ClientController
{
    public function __construct(private readonly Client $client)
    {
    }

    public function index(): void
    {
        if (Auth::user() === null) {
            header('Location: index.php?action=login', true, 303);
            exit;
        }

        $error = Session::consumeFlash('client_error');
        $success = Session::consumeFlash('client_success');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Session::hasValidCsrfToken($_POST['csrf_token'] ?? null)) {
                http_response_code(403);
                $error = 'Votre session a expiré. Rechargez la page et réessayez.';
            } else {
                $operation = is_string($_POST['operation'] ?? null) ? $_POST['operation'] : 'create';

                if ($operation === 'delete') {
                    try {
                        $this->delete($_POST['id_client'] ?? null);
                        $success = 'Client supprimé.';
                    } catch (\DomainException $exception) {
                        $error = $exception->getMessage();
                    }
                } else {
                    $errors = $this->validate();
                    if ($errors !== null) {
                        $error = $errors;
                    } else {
                        $data = $this->data();
                        $password = $this->postString('client_password');
                        $passwordHash = $password === '' ? null : password_hash($password, PASSWORD_DEFAULT);
                        try {
                            if ($operation === 'update') {
                                $this->client->update((int) ($_POST['id_client'] ?? 0), $data, $passwordHash);
                                $success = 'Client mis à jour.';
                            } else {
                                $this->client->create($data, $passwordHash);
                                $success = 'Client enregistré.';
                            }
                        } catch (PDOException $exception) {
                            if (($exception->errorInfo[1] ?? null) !== 1062) {
                                throw $exception;
                            }

                            $error = 'Ce code client est déjà utilisé.';
                        }
                    }
                }
            }
        }

        $clients = $this->client->all();
        $editing = null;
        if (isset($_GET['edit']) && is_string($_GET['edit']) && ctype_digit($_GET['edit'])) {
            $editing = $this->client->find((int) $_GET['edit']);
        }

        require __DIR__ . '/../Views/clients/index.php';
    }

    private function delete(mixed $id): void
    {
        if (!is_string($id) && !is_int($id)) {
            throw new \DomainException('Identifiant invalide');
        }

        $id = (int) $id;
        if ($id < 1) {
            throw new \DomainException('Identifiant invalide');
        }

        try {
            $this->client->delete($id);
        } catch (PDOException $exception) {
            throw new \DomainException('Ce client est utilisé ailleurs et ne peut pas être supprimé.');
        }
    }

    private function validate(): ?string
    {
        $code = trim($this->postString('code_client'));
        $name = trim($this->postString('nom'));
        $phone = trim($this->postString('telephone'));
        $email = trim($this->postString('email'));

        if ($code === '' || strlen($code) > 40) {
            return 'Saisissez un code client (40 caractères maximum).';
        }
        if ($name === '' || strlen($name) > 100) {
            return 'Saisissez le nom du client (100 caractères maximum).';
        }
        if ($phone === '' || strlen($phone) > 30) {
            return 'Saisissez le numéro de téléphone (30 caractères maximum).';
        }
        if ($email !== '' && (strlen($email) > 190 || filter_var($email, FILTER_VALIDATE_EMAIL) === false)) {
            return 'Saisissez une adresse email valide.';
        }

        $password = $this->postString('client_password');
        $confirmation = $this->postString('client_password_confirmation');
        if ($password !== '' || $confirmation !== '') {
            if (preg_match_all('/./us', $password, $passwordCharacters) === false
                || count($passwordCharacters[0]) < 6
                || strlen($password) > 72) {
                return 'Le mot de passe temporaire doit contenir au moins 6 caractères (72 octets maximum).';
            }
            if (!hash_equals($password, $confirmation)) {
                return 'Les deux mots de passe client ne correspondent pas.';
            }
        }

        return null;
    }

    private function data(): array
    {
        $user = Auth::user();

        return [
            'code_client' => trim($this->postString('code_client')),
            'nom' => trim($this->postString('nom')),
            'postnom' => $this->nullable('postnom'),
            'prenom' => $this->nullable('prenom'),
            'telephone' => trim($this->postString('telephone')),
            'email' => $this->nullable('email'),
            'adresse' => $this->nullable('adresse'),
            'reference_piece' => $this->nullable('reference_piece'),
            'statut' => $this->postString('statut'),
            'notes' => $this->nullable('notes'),
            'cree_par' => $user['id'] ?? null,
        ];
    }

    private function nullable(string $key): ?string
    {
        $value = trim($this->postString($key));

        return $value === '' ? null : $value;
    }

    private function postString(string $key): string
    {
        $value = $_POST[$key] ?? '';

        return is_string($value) ? $value : '';
    }
}
