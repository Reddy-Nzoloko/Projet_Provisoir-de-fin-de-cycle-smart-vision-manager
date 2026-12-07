<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Session;
use App\Models\Client;

final class ClientPortalController
{
    public function __construct(private readonly Client $clients)
    {
    }

    public function login(): void
    {
        if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'POST'], true)) {
            http_response_code(405);
            header('Allow: GET, POST');
            return;
        }

        if (Auth::client() !== null) {
            $this->redirect('index.php?action=client-dashboard');
        }
        if (Auth::user() !== null) {
            $this->redirect('index.php');
        }

        $error = Session::consumeFlash('client_auth_error');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Session::hasValidCsrfToken($_POST['csrf_token'] ?? null)) {
                http_response_code(403);
                $error = 'Votre session a expiré. Rechargez la page et réessayez.';
            } else {
                $code = trim($this->postString('code_client'));
                $password = $this->postString('password');

                if ($code === '' || strlen($code) > 40 || $password === '' || strlen($password) > 1024) {
                    $error = 'Saisissez votre code client et votre mot de passe.';
                } else {
                    $client = $this->clients->authenticate($code, $password);

                    if ($client === null) {
                        $error = 'Code client ou mot de passe incorrect, ou compte inactif.';
                    } else {
                        Auth::loginClient($client);
                        $destination = (bool) $client['password_change_required']
                            ? 'index.php?action=client-change-password'
                            : 'index.php?action=client-dashboard';
                        $this->redirect($destination);
                    }
                }
            }
        }

        require __DIR__ . '/../Views/client-portal/login.php';
    }

    public function dashboard(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            http_response_code(405);
            header('Allow: GET');
            return;
        }

        $client = $this->requireActiveClient();
        if ((bool) $client['password_change_required']) {
            $this->redirect('index.php?action=client-change-password');
        }

        $subscriptions = $this->clients->portalSubscriptions((int) $client['id_client']);
        $consumption = $this->clients->portalConsumption((int) $client['id_client']);
        $totalReceived = 0.0;
        $totalSent = 0.0;
        foreach ($consumption as $day) {
            $totalReceived += (float) $day['octets_recus'];
            $totalSent += (float) $day['octets_envoyes'];
        }
        $success = Session::consumeFlash('client_success');
        $error = Session::consumeFlash('client_profile_error');

        require __DIR__ . '/../Views/client-portal/dashboard.php';
    }

    public function changePassword(): void
    {
        if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'POST'], true)) {
            http_response_code(405);
            header('Allow: GET, POST');
            return;
        }

        $client = $this->requireActiveClient();
        $mustChangePassword = (bool) $client['password_change_required'];
        $error = Session::consumeFlash('client_password_error');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Session::hasValidCsrfToken($_POST['csrf_token'] ?? null)) {
                http_response_code(403);
                $error = 'Votre session a expiré. Rechargez la page et réessayez.';
            } else {
                $currentPassword = $this->postString('current_password');
                $newPassword = $this->postString('new_password');
                $confirmation = $this->postString('password_confirmation');
                $newPasswordCharacterCount = preg_match_all('/./us', $newPassword, $newPasswordCharacters);

                if ($currentPassword === '' || strlen($currentPassword) > 1024) {
                    $error = 'Saisissez le mot de passe temporaire ou actuel.';
                } elseif ($newPasswordCharacterCount === false || $newPasswordCharacterCount < 6 || strlen($newPassword) > 72) {
                    $error = 'Choisissez un nouveau mot de passe d’au moins 6 caractères (72 octets maximum).';
                } elseif (hash_equals($currentPassword, $newPassword)) {
                    $error = 'Le nouveau mot de passe doit être différent du mot de passe temporaire ou actuel.';
                } elseif (!hash_equals($newPassword, $confirmation)) {
                    $error = 'Les deux nouveaux mots de passe ne correspondent pas.';
                } elseif ($this->clients->updatePortalPassword(
                    (int) $client['id_client'],
                    $currentPassword,
                    $newPassword
                )) {
                    Session::flash('client_success', 'Votre mot de passe a été modifié.');
                    $this->redirect('index.php?action=client-dashboard');
                } else {
                    $error = 'Le mot de passe actuel est incorrect.';
                }
            }
        }

        require __DIR__ . '/../Views/client-portal/change-password.php';
    }

    public function updateProfile(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            header('Allow: POST');
            return;
        }

        $client = $this->requireActiveClient();
        if ((bool) $client['password_change_required']) {
            $this->redirect('index.php?action=client-change-password');
        }
        if (!Session::hasValidCsrfToken($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            $error = 'Votre session a expiré. Rechargez la page et réessayez.';
            require __DIR__ . '/../Views/errors/forbidden.php';
            return;
        }

        $profile = [
            'nom' => trim($this->postString('nom')),
            'postnom' => trim($this->postString('postnom')),
            'prenom' => trim($this->postString('prenom')),
            'telephone' => trim($this->postString('telephone')),
            'email' => trim($this->postString('email')),
            'adresse' => trim($this->postString('adresse')),
        ];
        $error = $this->validateProfile($profile);

        if ($error !== null) {
            Session::flash('client_profile_error', $error);
        } else {
            $this->clients->updatePortalProfile((int) $client['id_client'], [
                'nom' => $profile['nom'],
                'postnom' => $profile['postnom'] === '' ? null : $profile['postnom'],
                'prenom' => $profile['prenom'] === '' ? null : $profile['prenom'],
                'telephone' => $profile['telephone'],
                'email' => $profile['email'] === '' ? null : $profile['email'],
                'adresse' => $profile['adresse'] === '' ? null : $profile['adresse'],
            ]);
            Session::flash('client_success', 'Votre profil a été mis à jour.');
        }

        $this->redirect('index.php?action=client-dashboard');
    }

    public function logout(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            header('Allow: POST');
            return;
        }

        if (Auth::client() === null || !Session::hasValidCsrfToken($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            $error = 'Votre session a expiré. Rechargez la page et réessayez.';
            require __DIR__ . '/../Views/errors/forbidden.php';
            return;
        }

        Auth::logout();
        Session::start();
        Session::flash('success', 'Vous êtes déconnecté.');
        $this->redirect('index.php?action=client-login');
    }

    private function postString(string $key): string
    {
        $value = $_POST[$key] ?? '';

        return is_string($value) ? $value : '';
    }

    private function requireActiveClient(): array
    {
        $authenticatedClient = Auth::client();
        if ($authenticatedClient === null) {
            if (Auth::user() !== null) {
                $this->redirect('index.php');
            }

            $this->redirect('index.php?action=client-login');
        }

        $client = $this->clients->portalProfile((int) $authenticatedClient['id']);
        if ($client === null) {
            Auth::logout();
            Session::start();
            Session::flash('client_auth_error', 'Votre compte n’est plus actif. Contactez l’administrateur.');
            $this->redirect('index.php?action=client-login');
        }

        return $client;
    }

    private function validateProfile(array $profile): ?string
    {
        if ($profile['nom'] === '' || strlen($profile['nom']) > 100) {
            return 'Le nom est obligatoire (100 caractères maximum).';
        }
        if (strlen($profile['postnom']) > 100 || strlen($profile['prenom']) > 100) {
            return 'Le prénom et le postnom ne peuvent pas dépasser 100 caractères.';
        }
        if ($profile['telephone'] === '' || strlen($profile['telephone']) > 30) {
            return 'Le téléphone est obligatoire (30 caractères maximum).';
        }
        if ($profile['email'] !== ''
            && (strlen($profile['email']) > 190 || filter_var($profile['email'], FILTER_VALIDATE_EMAIL) === false)) {
            return 'Saisissez une adresse e-mail valide.';
        }
        if (strlen($profile['adresse']) > 255) {
            return 'L’adresse ne peut pas dépasser 255 caractères.';
        }

        return null;
    }

    private function redirect(string $location): never
    {
        header('Location: ' . $location, true, 303);
        exit;
    }
}
