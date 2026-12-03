<?php

namespace Plugins\Pasos\Http;

use Cms\Http\Request;
use Cms\Http\Response;
use Cms\Support\Throttle;
use Plugins\Pasos\Pasos;

class StepController
{
    private const THROTTLE = 20;

    public function store(Request $request): Response
    {
        $type = (string) $request->param('type');
        $form = Pasos::form($type);

        if (!$form) {
            return Response::notFound();
        }

        $back = lang_url('/' . $type);

        // Campo trampa para robots
        if (trim((string) $request->input('website', '')) !== '') {
            return Response::redirect($back . '#paso-form');
        }

        $followUp = $request->input('follow_up');
        $old = [
            'first_name' => mb_substr(trim((string) $request->input('first_name', '')), 0, 100),
            'last_name' => mb_substr(trim((string) $request->input('last_name', '')), 0, 100),
            'email' => mb_substr(trim((string) $request->input('email', '')), 0, 190),
            'phone' => mb_substr(trim((string) $request->input('phone', '')), 0, 50),
            'follow_up' => in_array($followUp, ['si', 'no'], true) ? $followUp : '',
            'options' => array_values(array_intersect((array) $request->input('options', []), $form['options'])),
            'message' => mb_substr(trim((string) $request->input('message', '')), 0, 3000),
        ];

        $errors = [];

        if (!empty($form['message_required']) && $old['message'] === '') {
            $errors['message'] = __('Este campo es obligatorio.');
        }

        if (!empty($form['follow_up']) && $old['follow_up'] === '') {
            $errors['follow_up'] = __('Elige una opción.');
        }

        if ($old['first_name'] === '') {
            $errors['first_name'] = __('Escribe tu nombre.');
        }

        if ($old['email'] === '' && $old['phone'] === '') {
            $errors['phone'] = __('Déjanos un teléfono o un correo para contactarte.');
        }

        if ($old['email'] !== '' && !filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = __('El correo no parece válido.');
        }

        if ($old['phone'] !== '' && strlen(preg_replace('/\D/', '', $old['phone'])) < 7) {
            $errors['phone'] = __('Escribe un teléfono o WhatsApp válido.');
        }

        // Por navegador (sesión) y por IP: máximo 8 solicitudes por hora entre todos los formularios públicos
        if (!$errors && (time() - (int) ($_SESSION['step_last'] ?? 0) < self::THROTTLE || Throttle::tooMany('forms:' . Throttle::ip(), 8, 3600))) {
            $errors['form'] = __('Ya recibimos tu solicitud hace un momento. Espera unos segundos para enviar otra.');
        }

        if ($errors) {
            $_SESSION[Pasos::SESSION_KEY] = ['type' => $type, 'errors' => $errors, 'old' => $old];

            return Response::redirect($back . '#paso-form');
        }

        db()->insert('step_requests', [
            'type' => $type,
            'first_name' => $old['first_name'],
            'last_name' => $old['last_name'] ?: null,
            'email' => $old['email'] ?: null,
            'phone' => $old['phone'] ?: null,
            'follow_up' => $old['follow_up'] === '' ? null : (int) ($old['follow_up'] === 'si'),
            'options' => $old['options'] ? json_encode($old['options'], JSON_UNESCAPED_UNICODE) : null,
            'message' => $old['message'] ?: null,
            'locale' => locale(),
            'status' => 'nueva',
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        $_SESSION['step_last'] = time();
        Throttle::hit('forms:' . Throttle::ip(), 3600);
        $_SESSION[Pasos::SESSION_KEY] = ['type' => $type, 'ok' => $old['first_name']];
        $this->notify($form, $old);

        return Response::redirect($back . '#paso-form');
    }

    /** Aviso por correo a la iglesia (si hay correo en Ajustes). La solicitud queda en el panel aunque falle. */
    private function notify(array $form, array $v): void
    {
        $to = (string) option('email', '');

        if ($to === '' || !function_exists('mail')) {
            return;
        }

        $host = preg_replace('/[^a-z0-9.\-]/i', '', $_SERVER['HTTP_HOST'] ?? 'localhost');
        $name = trim($v['first_name'] . ' ' . $v['last_name']);
        $lines = array_filter([
            'Nueva solicitud desde el sitio web: ' . $form['label'],
            '',
            'Nombre: ' . $name,
            'Teléfono / WhatsApp: ' . ($v['phone'] ?: '—'),
            'Correo: ' . ($v['email'] ?: '—'),
            $v['follow_up'] !== '' ? '¿Desea que lo contacten?: ' . ($v['follow_up'] === 'si' ? 'Sí' : 'No') : null,
            $v['options'] ? 'Intereses: ' . implode(', ', $v['options']) : null,
            $v['message'] !== '' ? ($form['message_label'] . "\n" . $v['message']) : null,
            '',
            'Ver todas: https://' . $host . '/admin/pasos',
        ], fn ($line) => $line !== null);
        $headers = ['Content-Type: text/plain; charset=UTF-8', 'From: Sitio web <no-reply@' . $host . '>'];

        if ($v['email'] !== '') {
            $headers[] = 'Reply-To: ' . str_replace(["\r", "\n"], '', $v['email']);
        }

        @mail($to, '=?UTF-8?B?' . base64_encode($form['label'] . ': ' . $name) . '?=', implode("\n", $lines), implode("\r\n", $headers));
    }
}
