<?php

namespace App\Console\Commands;

use App\Models\HistoricoRequerimento;
use App\Models\Requerimento;
use App\Support\Auditoria;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExpirarRequerimentos extends Command
{
    protected $signature = 'requerimentos:expirar';

    protected $description = 'Arquiva processos sem resposta à complementação após o prazo legal (120 dias + prorrogações)';

    public function handle(): int
    {
        $limite = now()->subDays(Requerimento::DIAS_LIMITE_COMPLEMENTACAO);
        $arquivados = 0;

        Requerimento::query()
            ->where('status', Requerimento::STATUS_AGUARDANDO_COMPLEMENTACAO)
            ->where(function ($q) use ($limite) {
                $q->where('prazo_complementacao_limite', '<=', now())
                  ->orWhere(function ($sub) use ($limite) {
                      $sub->whereNull('prazo_complementacao_limite')
                          ->whereRaw('COALESCE(data_ciencia_complementacao, data_devolucao) <= ?', [$limite]);
                  });
            })
            ->orderBy('id')
            ->chunkById(100, function ($requerimentos) use (&$arquivados) {
                foreach ($requerimentos as $requerimento) {
                    $foiArquivado = DB::transaction(function () use ($requerimento) {
                        $atual = Requerimento::query()
                            ->lockForUpdate()
                            ->findOrFail($requerimento->id);

                        if (!$atual->arquivarSeComplementacaoVencida()) {
                            return false;
                        }

                        HistoricoRequerimento::create([
                            'requerimento_id' => $atual->id,
                            'user_id' => $atual->usuario_id,
                            'status' => Requerimento::STATUS_ARQUIVADO_COMPLEMENTACAO,
                            'observacao' => 'Processo arquivado após vencimento do prazo legal para complementação.',
                        ]);

                        Auditoria::registrar('Processo arquivado automaticamente por decurso de prazo', $atual, [
                            'prazo_prorrogado_dias' => $atual->prazo_prorrogado_dias,
                        ], $atual->usuario);

                        return true;
                    });

                    if ($foiArquivado) {
                        $arquivados++;
                    }
                }
            });

        $this->info("Processos arquivados: {$arquivados}.");

        return self::SUCCESS;
    }
}
