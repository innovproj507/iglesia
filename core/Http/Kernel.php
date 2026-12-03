<?php

namespace Cms\Http;

use Cms\Application;
use Cms\Support\Locale;

class Kernel
{
    public function __construct(private Application $app, private Router $router)
    {
    }

    public function handle(): void
    {
        $this->sendSecurityHeaders();
        $this->startSession();

        // /en/… → inglés; el enrutador recibe la ruta sin el prefijo
        $request = Locale::fromRequest(Request::capture());
        $isInstallPath = $request->path === '/install' || str_starts_with($request->path, '/install/');

        if (!$this->app->isInstalled() && !$isInstallPath) {
            Response::redirect('/install')->send();

            return;
        }

        // Una vez instalado (existe .env) el instalador queda cerrado por completo:
        // de lo contrario cualquiera podría reescribir .env y apuntar el sitio a otra base de datos.
        if ($this->app->isInstalled() && $isInstallPath) {
            Response::notFound()->send();

            return;
        }

        do_action('cms.boot');

        $response = $this->router->dispatch($request);

        if (!Locale::isDefault() && $response->isHtml()) {
            $response = $response->withBody(Locale::localizeHtml($response->body()));
        }

        $response->send();
    }

    public static function isHttps(): bool
    {
        return ($_SERVER['HTTPS'] ?? '') === 'on'
            || ($_SERVER['SERVER_PORT'] ?? '') === '443'
            || strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    }

    private function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');

        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => self::isHttps(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_start();
    }

    private function sendSecurityHeaders(): void
    {
        if (headers_sent()) {
            return;
        }

        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header("Content-Security-Policy: frame-ancestors 'self'; base-uri 'self'; object-src 'none'; form-action 'self'");
        header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
        header_remove('X-Powered-By');

        // Una vez en HTTPS, el navegador no vuelve a intentar HTTP (1 año)
        if (self::isHttps()) {
            header('Strict-Transport-Security: max-age=31536000');
        }
    }
}
