<?php

namespace Plugins\Visitas;

use Cms\Admin\AdminMenu;
use Cms\Hooks\HookManager;
use Cms\Http\Middleware\AuthMiddleware;
use Cms\Http\Middleware\CapabilityMiddleware;
use Cms\Http\Middleware\CsrfMiddleware;
use Cms\Http\Router;
use Cms\Plugins\PluginInterface;
use Plugins\Visitas\Http\VisitAdminController;
use Plugins\Visitas\Http\VisitController;

/**
 * "Visítanos": la página /visitanos (plantilla del tema page-visitanos.php) envía aquí el formulario
 * "Planifica tu visita". Las solicitudes quedan en Admin → Visitas para que alguien contacte al visitante.
 */
class Visitas implements PluginInterface
{
    public const SESSION_KEY = 'visit_form';

    public function register(HookManager $hooks): void
    {
        $hooks->addAction('router.routes', function (Router $router) {
            $router->post('/visitanos', [VisitController::class, 'store'], [CsrfMiddleware::class]);

            $router->group('/admin', function (Router $router) {
                $cap = [CapabilityMiddleware::class, 'edit_posts'];
                $router->get('/visitas', [VisitAdminController::class, 'index'], [$cap]);
                $router->post('/visitas/{id}/estado', [VisitAdminController::class, 'toggle'], [CsrfMiddleware::class, $cap]);
                $router->post('/visitas/{id}/eliminar', [VisitAdminController::class, 'destroy'], [CsrfMiddleware::class, $cap]);
            }, [AuthMiddleware::class]);
        });

        $hooks->addAction('admin.menu', function (AdminMenu $menu) {
            $new = self::newCount();
            $menu->register('visitas', 'Visitas' . ($new ? " ({$new})" : ''), 'heart', 'edit_posts', '/admin/visitas', null, 17);
        });
    }

    public static function newCount(): int
    {
        try {
            return (int) db()->count('visit_requests', ['status' => 'nueva']);
        } catch (\Throwable) {
            return 0;
        }
    }

    /** Datos del formulario para la plantilla: éxito, errores y lo que ya se había escrito. */
    public static function formState(): array
    {
        $state = $_SESSION[self::SESSION_KEY] ?? [];
        unset($_SESSION[self::SESSION_KEY]);

        return $state + ['ok' => null, 'errors' => [], 'old' => []];
    }

    /** Próximo domingo (o hoy si es domingo), para sugerir la fecha de la visita. */
    public static function nextSunday(): string
    {
        return date('w') === '0' ? date('Y-m-d') : date('Y-m-d', strtotime('next sunday'));
    }

    public function activate(): void
    {
    }

    public function deactivate(): void
    {
    }

    public function uninstall(): void
    {
    }
}
