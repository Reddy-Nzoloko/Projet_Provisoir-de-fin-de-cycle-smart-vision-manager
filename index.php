<?php

declare(strict_types=1);

require __DIR__ . '/app/Core/Database.php';
require __DIR__ . '/app/Core/Session.php';
require __DIR__ . '/app/Core/Auth.php';
require __DIR__ . '/vendor/autoload.php';
require __DIR__ . '/app/Models/User.php';
require __DIR__ . '/app/Models/Dashboard.php';
require __DIR__ . '/app/Models/Equipment.php';
require __DIR__ . '/app/Models/Client.php';
require __DIR__ . '/app/Models/ClientAccess.php';
require __DIR__ . '/app/Controllers/AuthController.php';
require __DIR__ . '/app/Controllers/DashboardController.php';
require __DIR__ . '/app/Controllers/EquipmentController.php';
require __DIR__ . '/app/Controllers/ClientController.php';
require __DIR__ . '/app/Controllers/ClientAccessController.php';
require __DIR__ . '/app/Controllers/ClientPortalController.php';

use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Session;
use App\Models\Dashboard;
use App\Models\Equipment;
use App\Models\Client;
use App\Models\User;

try {
    Session::start();
    $connection = Database::connect();
    $users = new User($connection);
    $action = $_GET['action'] ?? 'dashboard';

    if (!is_string($action)) {
        http_response_code(404);
        require __DIR__ . '/app/Views/errors/not-found.php';
        exit;
    }

    if (in_array($action, ['login', 'setup', 'logout', 'forgot-password', 'reset-password'], true)) {
        $controller = new AuthController($users);

        match ($action) {
            'login' => $controller->login(),
            'setup' => $controller->setup(),
            'logout' => $controller->logout(),
            'forgot-password' => $controller->requestPasswordReset(),
            'reset-password' => $controller->resetPassword(),
        };
        exit;
    }

    if (in_array($action, [
        'client-login',
        'client-dashboard',
        'client-change-password',
        'client-profile',
        'client-logout',
    ], true)) {
        $controller = new \App\Controllers\ClientPortalController(new Client($connection));

        match ($action) {
            'client-login' => $controller->login(),
            'client-dashboard' => $controller->dashboard(),
            'client-change-password' => $controller->changePassword(),
            'client-profile' => $controller->updateProfile(),
            'client-logout' => $controller->logout(),
        };
        exit;
    }

    if ($action === 'equipements') {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            header('Allow: GET, POST');
            exit;
        }

        if (Auth::user() === null) {
            header('Location: index.php?action=login', true, 303);
            exit;
        }

        (new \App\Controllers\EquipmentController(new Equipment($connection)))->index();
        exit;
    }

    if ($action === 'clients') {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            header('Allow: GET, POST');
            exit;
        }

        if (Auth::user() === null) {
            header('Location: index.php?action=login', true, 303);
            exit;
        }

        (new \App\Controllers\ClientController(new Client($connection)))->index();
        exit;
    }

    if ($action === 'acces-clients') {
        if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'POST'], true)) {
            http_response_code(405);
            header('Allow: GET, POST');
            exit;
        }

        if (Auth::user() === null) {
            header('Location: index.php?action=login', true, 303);
            exit;
        }

        (new \App\Controllers\ClientAccessController(new \App\Models\ClientAccess($connection)))->index();
        exit;
    }

    if ($action !== 'dashboard') {
        http_response_code(404);
        require __DIR__ . '/app/Views/errors/not-found.php';
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        http_response_code(405);
        header('Allow: GET');
        exit;
    }

    if (Auth::user() === null) {
        header('Location: index.php?action=login', true, 303);
        exit;
    }

    (new DashboardController(new Dashboard($connection)))->index();
} catch (PDOException $exception) {
    error_log('Smart Vision Manager database error: ' . $exception->getMessage());
    http_response_code(503);
    require __DIR__ . '/app/Views/errors/database.php';
}
