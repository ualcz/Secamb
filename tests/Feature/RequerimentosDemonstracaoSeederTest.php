<?php

use App\Models\DocumentoRequerimento;
use App\Models\HistoricoRequerimento;
use App\Models\Requerimento;
use Database\Seeders\CidadaosTesteSeeder;
use Database\Seeders\RequerimentosDemonstracaoSeeder;
use Database\Seeders\SecambSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('demonstration seeder creates varied license types and statuses idempotently', function () {
    Storage::fake('local');

    $this->seed(CidadaosTesteSeeder::class);
    $this->seed(SecambSeeder::class);
    $this->seed(RequerimentosDemonstracaoSeeder::class);

    $requerimentos = Requerimento::query()
        ->where('numero_protocolo', 'like', 'DEMO-SECAMB-%');

    foreach ((clone $requerimentos)->with('historicos')->get() as $requerimento) {
        expect($requerimento->historicos->first()->status)->toBe(Requerimento::STATUS_PROTOCOLADO)
            ->and($requerimento->historicos->last()->status)->toBe($requerimento->status);
    }

    $processosComRelacionamentos = (clone $requerimentos)
        ->with('empreendimento.representantes', 'empreendimento.tecnicos', 'tecnicoResponsavel')
        ->get();
    $quantidadeTecnicos = $processosComRelacionamentos->map(function ($requerimento) {
        $empreendimento = $requerimento->empreendimento;
        $quantidade = $empreendimento->tecnicos->count();

        expect($empreendimento->nome)->toStartWith('Empreendimento DEMO')
            ->and($empreendimento->representantes->pluck('id')->all())->toContain($requerimento->usuario_id)
            ->and($quantidade)->toBeGreaterThan(0)
            ->and($quantidade)->toBeLessThanOrEqual(3);

        foreach ($empreendimento->tecnicos as $tecnico) {
            expect($tecnico->role)->toBe('cidadao')
                ->and($tecnico->tipo_registro)->toBe('fisica');
        }

        expect($requerimento->tecnicoResponsavel->role)->toBe('servidor');

        return $quantidade;
    });

    expect((clone $requerimentos)->count())->toBe(12)
        ->and((clone $requerimentos)->distinct()->count('assunto_requerimento_id'))->toBe(12)
        ->and((clone $requerimentos)->distinct()->count('status'))->toBe(12)
        ->and((clone $requerimentos)->distinct()->count('empreendimento_id'))->toBe(12)
        ->and($quantidadeTecnicos->min())->toBe(1)
        ->and($quantidadeTecnicos->max())->toBe(3)
        ->and(HistoricoRequerimento::query()
            ->whereIn('requerimento_id', (clone $requerimentos)->select('id'))
            ->count())->toBe(50)
        ->and(DocumentoRequerimento::query()
            ->whereIn('requerimento_id', (clone $requerimentos)->select('id'))
            ->count())->toBe(13);

    $documentos = DocumentoRequerimento::query()
        ->whereIn('requerimento_id', (clone $requerimentos)->select('id'))
        ->get();

    foreach ($documentos as $documento) {
        Storage::disk('local')->assertExists($documento->caminho);
        expect($documento->isPdf())->toBeTrue()
            ->and(str_starts_with(Storage::disk('local')->get($documento->caminho), '%PDF-'))->toBeTrue();
    }

    $requerimentoLicencaEmitida = Requerimento::query()
        ->where('numero_protocolo', 'DEMO-SECAMB-009')
        ->firstOrFail();
    expect($requerimentoLicencaEmitida->historicos()->pluck('status')->all())->toBe([
        Requerimento::STATUS_PROTOCOLADO,
        Requerimento::STATUS_EM_ANALISE,
        Requerimento::STATUS_EM_ANALISE_TECNICA,
        Requerimento::STATUS_AGUARDANDO_COMPLEMENTACAO,
        Requerimento::STATUS_EM_ANALISE,
        Requerimento::STATUS_EM_ANALISE_TECNICA,
        Requerimento::STATUS_ANALISE_CONCLUIDA,
        Requerimento::STATUS_DEFERIDO,
        Requerimento::STATUS_LICENCA_EMITIDA,
    ]);

    $solicitacaoDocumento = $requerimentoLicencaEmitida->historicos()
        ->where('solicita_novo_documento', true)
        ->firstOrFail();
    $historicoCorrecao = $requerimentoLicencaEmitida->historicos()
        ->where('user_id', $requerimentoLicencaEmitida->usuario_id)
        ->where('status', Requerimento::STATUS_EM_ANALISE)
        ->firstOrFail();
    $documentoCorrecao = DocumentoRequerimento::query()
        ->where('requerimento_id', $requerimentoLicencaEmitida->id)
        ->where('nome_documento', 'Relatório ambiental corrigido')
        ->firstOrFail();

    expect($solicitacaoDocumento->nome_documento_solicitado)->toBe('Relatório ambiental atualizado')
        ->and($historicoCorrecao->observacao)->toContain('documento corrigido')
        ->and($documentoCorrecao->historico_requerimento_id)->toBe($historicoCorrecao->id)
        ->and($documentoCorrecao->historico->status)->toBe(Requerimento::STATUS_EM_ANALISE);

    $this->seed(RequerimentosDemonstracaoSeeder::class);

    expect((clone $requerimentos)->count())->toBe(12)
        ->and(HistoricoRequerimento::query()
            ->whereIn('requerimento_id', (clone $requerimentos)->select('id'))
            ->count())->toBe(50)
        ->and(DocumentoRequerimento::query()
            ->whereIn('requerimento_id', (clone $requerimentos)->select('id'))
            ->count())->toBe(13);
});
