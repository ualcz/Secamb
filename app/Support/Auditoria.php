<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

final class Auditoria
{
    public static function registrar(
        string $descricao,
        ?Model $subject = null,
        array $propriedades = [],
        ?Model $causador = null,
        string $logName = 'secamb'
    ): void {
        try {
            $request = request();
            $meta = array_filter([
                'ip' => $request?->ip(),
                'user_agent' => $request?->userAgent() ? mb_substr((string) $request->userAgent(), 0, 180) : null,
            ], fn ($v) => $v !== null && $v !== '');

            $logger = activity($logName);

            $autor = $causador ?? Auth::user();
            if ($autor) {
                $logger->causedBy($autor);
            }

            if ($subject) {
                $logger->performedOn($subject);
            }

            $logger->withProperties(array_merge($meta, $propriedades))
                ->log($descricao);
        } catch (\Throwable) {
            // Auditoria não deve interromper o fluxo principal caso ocorra falha pontual
        }
    }
}
