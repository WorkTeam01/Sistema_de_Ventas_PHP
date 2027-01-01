<?php

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Config;
use App\Core\Middleware;
use App\Helpers\ErrorPage;

class PermissionMiddleware implements Middleware
{
    public function __construct(private string $permiso)
    {
    }

    public function handle(): bool
    {
        if (!Auth::check()) {
            Auth::startSession();
            $_SESSION['mensaje'] = 'Debes iniciar sesión para acceder a esta página.';
            $_SESSION['icono']   = 'warning';
            header('Location: ' . rtrim(Config::get('APP_URL', ''), '/') . '/auth');
            exit();
        }

        if (Auth::can($this->permiso)) {
            return true;
        }

        ErrorPage::forbidden('No tienes permisos para acceder a esta página.', Auth::landingPath());
        exit();
    }
}
