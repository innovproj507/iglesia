<?php

namespace Plugins\Visitas\Http;

use Cms\Admin\Controllers\AdminController;
use Cms\Http\Request;
use Cms\Http\Response;

class VisitAdminController extends AdminController
{
    public function index(Request $request): Response
    {
        $filter = $request->input('ver') === 'todas' ? 'todas' : ($request->input('ver') === 'contactadas' ? 'contactadas' : 'nuevas');
        $where = match ($filter) {
            'nuevas' => ['status' => 'nueva'],
            'contactadas' => ['status' => 'contactada'],
            default => [],
        };

        return $this->render('visitas::admin/index', [
            'title' => 'Visitas',
            'filter' => $filter,
            'visits' => db()->select('visit_requests', '*', $where + ['ORDER' => ['created_at' => 'DESC'], 'LIMIT' => 200]),
            'counts' => [
                'nuevas' => db()->count('visit_requests', ['status' => 'nueva']),
                'contactadas' => db()->count('visit_requests', ['status' => 'contactada']),
                'todas' => db()->count('visit_requests'),
            ],
            'flash' => match ($request->input('ok')) {
                'estado' => 'Solicitud actualizada.',
                'eliminada' => 'Solicitud eliminada.',
                default => null,
            },
        ], 'visitas');
    }

    public function toggle(Request $request): Response
    {
        $id = (int) $request->param('id');
        $status = db()->get('visit_requests', 'status', ['id' => $id]);

        if ($status) {
            $contacted = $status !== 'contactada';
            db()->update('visit_requests', [
                'status' => $contacted ? 'contactada' : 'nueva',
                'contacted_at' => $contacted ? date('Y-m-d H:i:s') : null,
            ], ['id' => $id]);
        }

        return Response::redirect('/admin/visitas?ok=estado&ver=' . rawurlencode((string) $request->input('ver', 'nuevas')));
    }

    public function destroy(Request $request): Response
    {
        db()->delete('visit_requests', ['id' => (int) $request->param('id')]);

        return Response::redirect('/admin/visitas?ok=eliminada&ver=' . rawurlencode((string) $request->input('ver', 'nuevas')));
    }
}
