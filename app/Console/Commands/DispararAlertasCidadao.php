<?php

namespace App\Console\Commands;

use App\Services\AlertaCidadaoService;
use Illuminate\Console\Command;

class DispararAlertasCidadao extends Command
{
    protected $signature = 'alertas:disparar';

    protected $description = 'Verifica prazos de documentos e licenças e dispara alertas configurados aos cidadãos';

    public function handle(AlertaCidadaoService $service): int
    {
        $total = $service->processarAlertasAgendados();
        $this->info("Alertas disparados: {$total}.");

        return self::SUCCESS;
    }
}
