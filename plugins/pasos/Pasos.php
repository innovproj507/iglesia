<?php

namespace Plugins\Pasos;

use Cms\Admin\AdminMenu;
use Cms\Hooks\HookManager;
use Cms\Http\Middleware\AuthMiddleware;
use Cms\Http\Middleware\CapabilityMiddleware;
use Cms\Http\Middleware\CsrfMiddleware;
use Cms\Http\Router;
use Cms\Plugins\PluginInterface;
use Plugins\Ministerios\Ministerios;
use Plugins\Pasos\Http\StepAdminController;
use Plugins\Pasos\Http\StepController;

/**
 * Próximos pasos: cada página (oración, conoce a Jesús, bautismo, servir…) muestra debajo del texto
 * un botón que abre su formulario en una ventana. Las solicitudes quedan en Admin → Próximos pasos.
 */
class Pasos implements PluginInterface
{
    public const SESSION_KEY = 'step_form';

    public function register(HookManager $hooks): void
    {
        $hooks->addAction('router.routes', function (Router $router) {
            $router->post('/pasos/{type}', [StepController::class, 'store'], [CsrfMiddleware::class]);

            $router->group('/admin', function (Router $router) {
                $cap = [CapabilityMiddleware::class, 'edit_posts'];
                $router->get('/pasos', [StepAdminController::class, 'index'], [$cap]);
                $router->post('/pasos/{id}/estado', [StepAdminController::class, 'toggle'], [CsrfMiddleware::class, $cap]);
                $router->post('/pasos/{id}/eliminar', [StepAdminController::class, 'destroy'], [CsrfMiddleware::class, $cap]);
            }, [AuthMiddleware::class]);
        });

        $hooks->addAction('admin.menu', function (AdminMenu $menu) {
            $new = self::newCount();
            $menu->register('pasos', 'Próximos pasos' . ($new ? " ({$new})" : ''), 'heart', 'edit_posts', '/admin/pasos', null, 18);
        });

        // Botón + ventana con el formulario debajo del contenido de cada página de paso
        $hooks->addAction('front.after_content', function (?array $post = null) {
            $form = $post && ($post['post_type'] ?? '') === 'page' ? self::form((string) ($post['slug'] ?? '')) : null;

            if ($form) {
                $state = $_SESSION[self::SESSION_KEY] ?? [];

                if (($state['type'] ?? null) === $form['type']) {
                    unset($_SESSION[self::SESSION_KEY]);
                } else {
                    $state = [];
                }

                echo view('pasos::form', ['form' => $form, 'state' => $state + ['ok' => null, 'errors' => [], 'old' => []]]);
            }
        }, 15, 1);
    }

    /**
     * Formularios por página (la clave es el slug de la página y también el tipo de solicitud).
     * Los textos se traducen al mostrarlos.
     */
    public static function forms(): array
    {
        return [
            'mi-proximo-paso' => [
                'label' => 'Ayúdame a encontrar mi próximo paso',
                'heading' => '¿No sabes por dónde empezar?',
                'text' => 'Cuéntanos qué te interesa y un hermano de la iglesia se pondrá en contacto contigo para acompañarte.',
                'button' => 'Ayúdame a encontrar mi próximo paso',
                'submit' => 'Enviar',
                'options_label' => '¿Qué te gustaría dar como próximo paso?',
                'options' => ['Conocer a Jesús', 'Bautizarme', 'Servir en un ministerio', 'Unirme a una clase bíblica', 'Recibir oración'],
                'message_label' => '¿Algo más que quieras contarnos?',
            ],
            'conoce-a-jesus' => [
                'label' => 'Conoce a Jesús',
                'heading' => '¿Quieres conocer más de Jesús?',
                'text' => 'Nos encantaría acompañarte. Déjanos tus datos y un hermano de la iglesia te contactará.',
                'button' => 'Quiero conocer más de Jesús',
                'submit' => 'Enviar',
                'options_label' => '¿Qué te gustaría?',
                'options' => ['Conocer más de Jesús', 'Hablar con alguien', 'Estudiar la Biblia con alguien'],
                'message_label' => '¿Tienes alguna pregunta?',
            ],
            'bautismo' => [
                'label' => 'Bautismo',
                'heading' => '¿Tienes preguntas sobre el bautismo?',
                'text' => 'Será un gusto conversar contigo y estudiar juntos lo que la Biblia enseña sobre el bautismo.',
                'button' => 'Quiero saber más sobre el bautismo',
                'submit' => 'Enviar',
                'options_label' => '¿Qué te gustaría?',
                'options' => ['Tengo preguntas sobre el bautismo', 'Quiero bautizarme'],
                'message_label' => '¿Algo que quieras contarnos?',
            ],
            'servir' => [
                'label' => 'Servir',
                'heading' => '¿Quieres servir?',
                'text' => 'Cuéntanos en qué ministerio te gustaría servir y su líder se pondrá en contacto contigo.',
                'button' => 'Quiero servir',
                'submit' => 'Enviar',
                'options_label' => '¿En qué te gustaría servir?',
                'options' => 'ministries',
                'message_label' => 'Cuéntanos tus dones o experiencia (opcional)',
            ],
            'oracion' => [
                'label' => 'Petición de oración',
                'heading' => '¿Podemos orar por ti?',
                'text' => 'Será un honor orar por ti o por alguien que llevas en tu corazón.',
                'button' => 'Enviar una petición de oración',
                'title' => 'Petición de oración',
                'submit' => 'Enviar petición',
                'message_label' => '¿Cómo podemos orar por ti?',
                'message_required' => true,
                'follow_up' => true,
            ],
        ];
    }

    /** Formulario de una página, con las opciones resueltas (p. ej. la lista de ministerios). */
    public static function form(string $slug): ?array
    {
        $form = self::forms()[$slug] ?? null;

        if (!$form) {
            return null;
        }

        $form['type'] = $slug;
        $form['title'] ??= $form['label'];

        if (($form['options'] ?? null) === 'ministries') {
            $form['options'] = self::ministryNames();
        }

        $form['options'] ??= [];

        return $form;
    }

    /** Nombres de los ministerios (del menú "Ministerios"), en el idioma actual. */
    private static function ministryNames(): array
    {
        if (!class_exists(Ministerios::class)) {
            return [];
        }

        $names = [];

        foreach (array_keys(Ministerios::ministries()) as $id) {
            $post = db()->get('posts', ['id', 'title', 'slug', 'excerpt', 'content'], ['id' => $id]);
            $names[] = $post ? translate_post($post)['title'] : null;
        }

        return array_values(array_filter($names));
    }

    public static function newCount(): int
    {
        try {
            return (int) db()->count('step_requests', ['status' => 'nueva']);
        } catch (\Throwable) {
            return 0;
        }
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
