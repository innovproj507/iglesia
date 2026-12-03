<?php

namespace Cms\Admin\Controllers;

use Cms\Auth\AuthManager;
use Cms\Http\Request;
use Cms\Http\Response;
use Cms\Support\Throttle;
use Cms\Themes\View;

class AuthController
{
    public function __construct(private View $view, private AuthManager $auth)
    {
    }

    public function showLogin(Request $request): Response
    {
        if ($this->auth->check()) {
            return Response::redirect('/admin');
        }

        return Response::html($this->view->render('admin::auth/login', ['error' => null]));
    }

    public function login(Request $request): Response
    {
        $email = (string) $request->input('email', '');
        $password = (string) $request->input('password', '');

        // Freno a la fuerza bruta: 5 intentos fallidos por correo+IP y 20 por IP cada 15 minutos
        $window = 15 * 60;
        $userKey = 'login:' . Throttle::ip() . '|' . mb_strtolower(trim($email));
        $ipKey = 'login-ip:' . Throttle::ip();

        if (Throttle::tooMany($userKey, 5, $window) || Throttle::tooMany($ipKey, 20, $window)) {
            $minutes = (int) ceil(max(Throttle::retryAfter($userKey, $window), Throttle::retryAfter($ipKey, $window)) / 60);

            return Response::html($this->view->render('admin::auth/login', [
                'error' => "Demasiados intentos fallidos. Inténtalo de nuevo en {$minutes} min.",
            ]), 429);
        }

        if (!$this->auth->attempt($email, $password)) {
            Throttle::hit($userKey, $window);
            Throttle::hit($ipKey, $window);

            return Response::html($this->view->render('admin::auth/login', [
                'error' => 'Credenciales inválidas.',
            ]));
        }

        Throttle::clear($userKey);

        return Response::redirect('/admin');
    }

    public function logout(Request $request): Response
    {
        $this->auth->logout();

        return Response::redirect('/admin/login');
    }
}
