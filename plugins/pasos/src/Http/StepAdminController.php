<?php

namespace Plugins\Pasos\Http;

use Cms\Admin\Controllers\AdminController;
use Cms\Http\Request;
use Cms\Http\Response;
use Plugins\Pasos\Pasos;

class StepAdminController extends AdminController
{
    public function index(Request $request): Response
    {
        $forms = Pasos::forms();
        $type = (string) $request->input('tipo', '');
        $type = isset($forms[$type]) ? $type : '';
        $status = $request->input('ver') === 'contactadas' ? 'contactada' : ($request->input('ver') === 'todas' ? null : 'nueva');

        $where = array_filter(['type' => $type ?: null, 'status' => $status], fn ($v) => $v !== null);
        $countsByType = [];

        foreach (db()->pdo()->query("SELECT type, COUNT(*) FROM step_requests WHERE status = 'nueva' GROUP BY type")->fetchAll(\PDO::FETCH_KEY_PAIR) as $t => $n) {
            $countsByType[$t] = (int) $n;
        }

        return $this->render('pasos::admin/index', [
            'title' => 'Próximos pasos',
            'forms' => $forms,
            'type' => $type,
            'ver' => $status === 'nueva' ? 'nuevas' : ($status === 'contactada' ? 'contactadas' : 'todas'),
            'countsByType' => $countsByType,
            'requests' => db()->select('step_requests', '*', $where + ['ORDER' => ['created_at' => 'DESC'], 'LIMIT' => 200]),
            'flash' => match ($request->input('ok')) {
                'estado' => 'Solicitud actualizada.',
                'eliminada' => 'Solicitud eliminada.',
                default => null,
            },
        ], 'pasos');
    }

    public function toggle(Request $request): Response
    {
        $id = (int) $request->param('id');
        $status = db()->get('step_requests', 'status', ['id' => $id]);

        if ($status) {
            $contacted = $status !== 'contactada';
            db()->update('step_requests', [
                'status' => $contacted ? 'contactada' : 'nueva',
                'contacted_at' => $contacted ? date('Y-m-d H:i:s') : null,
            ], ['id' => $id]);
        }

        return Response::redirect('/admin/pasos?ok=estado&' . $this->keep($request));
    }

    public function destroy(Request $request): Response
    {
        db()->delete('step_requests', ['id' => (int) $request->param('id')]);

        return Response::redirect('/admin/pasos?ok=eliminada&' . $this->keep($request));
    }

    private function keep(Request $request): string
    {
        return http_build_query(['tipo' => (string) $request->input('tipo', ''), 'ver' => (string) $request->input('ver', 'nuevas')]);
    }
}
