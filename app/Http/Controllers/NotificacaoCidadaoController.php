<?php

namespace App\Http\Controllers;

use App\Models\NotificacaoCidadao;
use Illuminate\Http\Request;

class NotificacaoCidadaoController extends Controller
{
    public function index(Request $request)
    {
        $notificacoes = NotificacaoCidadao::with('requerimento')
            ->where('usuario_id', $request->user()->id)
            ->latest()
            ->paginate(20);

        $naoLidas = NotificacaoCidadao::where('usuario_id', $request->user()->id)
            ->naoLidas()
            ->count();

        return view('cidadao.alertas', compact('notificacoes', 'naoLidas'));
    }

    public function marcarLida(Request $request, NotificacaoCidadao $notificacao)
    {
        if ((int) $notificacao->usuario_id !== (int) $request->user()->id) {
            abort(403);
        }

        if ($notificacao->lida_em === null) {
            $notificacao->update(['lida_em' => now()]);
        }

        return redirect()->back()->with('sucesso', 'Alerta marcado como lido.');
    }

    public function marcarTodasLidas(Request $request)
    {
        NotificacaoCidadao::where('usuario_id', $request->user()->id)
            ->naoLidas()
            ->update(['lida_em' => now()]);

        return redirect()->back()->with('sucesso', 'Todos os alertas foram marcados como lidos.');
    }
}
