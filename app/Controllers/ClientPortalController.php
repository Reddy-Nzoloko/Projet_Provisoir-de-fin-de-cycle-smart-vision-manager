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
                        $this->redirect('index.php?action=client-dashboard');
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

        $subscriptions = $this->clients->portalSubscriptions((int) $client['id_client']);
        $consumption = $this->clients->portalConsumption((int) $client['id_client']);
        $totalReceived = 0.0;
        $totalSent = 0.0;
        foreach ($consumption as $day) {
            $totalReceived += (float) $day['octets_recus'];
            $totalSent += (float) $day['octets_envoyes'];
        }

        require __DIR__ . '/../Views/client-portal/dashboard.php';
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

    private function redirect(string $location): never
    {
        header('Location: ' . $location, true, 303);
        exit;
    }
}
