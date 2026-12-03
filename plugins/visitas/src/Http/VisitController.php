<?php

namespace Plugins\Visitas\Http;

use Cms\Http\Request;
use Cms\Http\Response;
use Cms\Support\Throttle;
use Plugins\Visitas\Visitas;

class VisitController
{
    /** Segundos mínimos entre dos envíos desde el mismo navegador. */
    private const THROTTLE = 30;

    public function store(Request $request): Response
    {
        $back = lang_url('/visitanos');

        // Campo trampa: los humanos no lo ven; si viene lleno es un robot (se finge éxito)
        if (trim((string) $request->input('website', '')) !== '') {
            return Response::redirect($back . '?enviado=1#planifica');
        }

        $old = [
            'name' => mb_substr(trim((string) $request->input('name', '')), 0, 150),
            'phone' => mb_substr(trim((string) $request->input('phone', '')), 0, 50),
            'email' => mb_substr(trim((string) $request->input('email', '')), 0, 190),
            'visit_date' => trim((string) $request->input('visit_date', '')),
            'adults' => max(1, min(30, (int) $request->input('adults', 1))),
            'children' => max(0, min(30, (int) $request->input('children', 0))),
            'message' => mb_substr(trim((string) $request->input('message', '')), 0, 2000),
        ];

        $errors = [];

        if ($old['name'] === '') {
            $errors['name'] = __('Escribe tu nombre.');
        }

        if (strlen(preg_replace('/\D/', '', $old['phone'])) < 7) {
            $errors['phone'] = __('Escribe un teléfono o WhatsApp válido.');
        }

        if ($old['email'] !== '' && !filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = __('El correo no parece válido.');
        }

        $date = $old['visit_date'] !== '' ? \DateTime::createFromFormat('Y-m-d', $old['visit_date']) : null;

        if ($old['visit_date'] !== '' && (!$date || $old['visit_date'] < date('Y-m-d'))) {
            $errors['visit_date'] = __('Elige una fecha de hoy en adelante.');
        }

        // Por navegador (sesión) y por IP: máximo 8 solicitudes por hora entre todos los formularios públicos
        if (!$errors && (time() - (int) ($_SESSION['visit_last'] ?? 0) < self::THROTTLE || Throttle::tooMany('forms:' . Throttle::ip(), 8, 3600))) {
            $errors['form'] = __('Ya recibimos tu solicitud hace un momento. Espera unos segundos para enviar otra.');
        }

        if ($errors) {
            $_SESSION[Visitas::SESSION_KEY] = ['errors' => $errors, 'old' => $old];

            return Response::redirect($back . '#planifica');
        }

        db()->insert('visit_requests', [
            'name' => $old['name'],
            'phone' => $old['phone'],
            'email' => $old['email'] ?: null,
            'visit_date' => $old['visit_date'] ?: null,
            'adults' => $old['adults'],
            'children' => $old['children'],
            'message' => $old['message'] ?: null,
            'locale' => locale(),
            'status' => 'nueva',
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        $_SESSION['visit_last'] = time();
        Throttle::hit('forms:' . Throttle::ip(), 3600);
        $_SESSION[Visitas::SESSION_KEY] = ['ok' => $old['name']];
        $this->notify($old);

        return Response::redirect($back . '?enviado=1#planifica');
    }

    /** Aviso por correo a la iglesia (si hay correo en Ajustes). Si el servidor no puede enviar, la solicitud igual queda en el panel. */
    private function notify(array $v): void
    {
        $to = (string) option('email', '');

        if ($to === '' || !function_exists('mail')) {
            return;
        }

        $host = preg_replace('/[^a-z0-9.\-]/i', '', $_SERVER['HTTP_HOST'] ?? 'localhost');
        $lines = [
            'Nueva solicitud de visita desde el sitio web:',
            '',
            'Nombre: ' . $v['name'],
            'Teléfono / WhatsApp: ' . $v['phone'],
            'Correo: ' . ($v['email'] ?: '—'),
            'Fecha de visita: ' . ($v['visit_date'] ? format_date($v['visit_date']) : 'Sin definir'),
            'Personas: ' . $v['adults'] . ' adulto(s), ' . $v['children'] . ' niño(s)',
            'Comentario: ' . ($v['message'] ?: '—'),
            '',
            'Ver todas: https://' . $host . '/admin/visitas',
        ];
        $headers = ['Content-Type: text/plain; charset=UTF-8', 'From: Sitio web <no-reply@' . $host . '>'];

        if ($v['email'] !== '') {
            $headers[] = 'Reply-To: ' . str_replace(["\r", "\n"], '', $v['email']);
        }

        @mail($to, '=?UTF-8?B?' . base64_encode('Nueva visita: ' . $v['name']) . '?=', implode("\n", $lines), implode("\r\n", $headers));
    }
}
