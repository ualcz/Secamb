<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CheckPermissao
{
    public function handle(Request $request, Closure $next, ...$permissoes)
    {
        if (!Auth::check()) {
            return redirect('/');
        }

        $usuario = Auth::user();

        if ($usuario->isAdmin()) {
            return $next($request);
        }

        if ($usuario->isServidor() && $usuario->cargo_id !== null) {
            foreach ($permissoes as $permissao) {
                if ($usuario->temPermissao(trim($permissao))) {
                    return $next($request);
                }
            }
        }

        abort(403, 'Acesso não autorizado para o seu cargo.');
    }
}
