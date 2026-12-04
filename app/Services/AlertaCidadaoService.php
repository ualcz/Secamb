<?php

namespace App\Services;

use App\Mail\AlertaCidadaoMail;
use App\Models\NotificacaoCidadao;
use App\Models\RegraAlerta;
use App\Models\Requerimento;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class AlertaCidadaoService
{
    public function dispararPorGatilho(
        string $gatilho,
        Requerimento $requerimento,
        array $contexto = [],
        ?string $chaveCiclo = null
    ): int {
        $regras = RegraAlerta::query()
            ->where('ativo', true)
            ->where('gatilho', $gatilho)
            ->get();

        if ($regras->isEmpty()) {
            return 0;
        }

        $requerimento->loadMissing(['usuario', 'protocoladoPor', 'assunto']);
        $disparos = 0;

        foreach ($regras as $regra) {
            if ($gatilho === 'status_alterado' && ! $regra->aplicaParaStatus($requerimento->status)) {
                continue;
            }

            $chave = $chaveCiclo
                ? "regra:{$regra->id}:req:{$requerimento->id}:{$chaveCiclo}"
                : null;

            $titulo = $this->renderizarTemplate($regra->titulo_template, $requerimento, $contexto);
            $mensagem = $this->renderizarTemplate($regra->mensagem_template, $requerimento, $contexto);

            $disparos += $this->entregar(
                requerimento: $requerimento,
                titulo: $titulo,
                mensagem: $mensagem,
                severidade: $regra->severidade,
                enviarEmail: (bool) $regra->enviar_email,
                notificacaoInterna: (bool) $regra->notificacao_interna,
                regra: $regra,
                chaveDeduplicacao: $chave
            );
        }

        return $disparos;
    }

    public function enviarAlertaManual(
        Requerimento $requerimento,
        string $titulo,
        string $mensagem,
        string $severidade = 'aviso',
        bool $enviarEmail = true
    ): int {
        $requerimento->loadMissing(['usuario', 'protocoladoPor']);

        return $this->entregar(
            requerimento: $requerimento,
            titulo: $titulo,
            mensagem: $mensagem,
            severidade: $severidade,
            enviarEmail: $enviarEmail,
            notificacaoInterna: true,
            regra: null,
            chaveDeduplicacao: null
        );
    }

    public function processarAlertasAgendados(): int
    {
        $total = 0;

        $regrasComplementacao = RegraAlerta::query()
            ->where('ativo', true)
            ->where('gatilho', 'complementacao_vencendo')
            ->whereNotNull('dias_antecedencia')
            ->get();

        if ($regrasComplementacao->isNotEmpty()) {
            Requerimento::with(['usuario', 'protocoladoPor', 'assunto', 'historicos'])
                ->where('status', Requerimento::STATUS_AGUARDANDO_COMPLEMENTACAO)
                ->chunkById(100, function ($requerimentos) use ($regrasComplementacao, &$total) {
                    foreach ($requerimentos as $req) {
                        $limite = $req->prazoLimiteComplementacao();
                        if (! $limite || $limite->isPast()) {
                            continue;
                        }

                        $diasRestantes = max(0, (int) now()->startOfDay()->diffInDays($limite->copy()->startOfDay(), false));
                        $ultimoPedido = $req->historicos
                            ->where('solicita_novo_documento', true)
                            ->sortByDesc('id')
                            ->first();

                        foreach ($regrasComplementacao as $regra) {
                            if ($diasRestantes <= (int) $regra->dias_antecedencia) {
                                $chave = "regra:{$regra->id}:req:{$req->id}:limite:{$limite->format('Ymd')}";
                                $titulo = $this->renderizarTemplate($regra->titulo_template, $req, [
                                    'documento' => $ultimoPedido?->nome_documento_solicitado ?? 'Complementação',
                                    'prazo_final' => $limite->format('d/m/Y'),
                                    'dias_restantes' => (string) $diasRestantes,
                                ]);
                                $mensagem = $this->renderizarTemplate($regra->mensagem_template, $req, [
                                    'documento' => $ultimoPedido?->nome_documento_solicitado ?? 'Complementação',
                                    'prazo_final' => $limite->format('d/m/Y'),
                                    'dias_restantes' => (string) $diasRestantes,
                                ]);

                                $total += $this->entregar(
                                    requerimento: $req,
                                    titulo: $titulo,
                                    mensagem: $mensagem,
                                    severidade: $regra->severidade,
                                    enviarEmail: (bool) $regra->enviar_email,
                                    notificacaoInterna: (bool) $regra->notificacao_interna,
                                    regra: $regra,
                                    chaveDeduplicacao: $chave
                                );
                            }
                        }
                    }
                });
        }

        $regrasLicenca = RegraAlerta::query()
            ->where('ativo', true)
            ->where('gatilho', 'licenca_vencendo')
            ->whereNotNull('dias_antecedencia')
            ->get();

        if ($regrasLicenca->isNotEmpty()) {
            Requerimento::with(['usuario', 'protocoladoPor', 'assunto'])
                ->where('status', Requerimento::STATUS_LICENCA_EMITIDA)
                ->whereNotNull('licenca_validade')
                ->where('licenca_validade', '>=', now()->toDateString())
                ->chunkById(100, function ($requerimentos) use ($regrasLicenca, &$total) {
                    foreach ($requerimentos as $req) {
                        $validade = Carbon::parse($req->licenca_validade);
                        $diasRestantes = max(0, (int) now()->startOfDay()->diffInDays($validade->copy()->startOfDay(), false));

                        foreach ($regrasLicenca as $regra) {
                            if ($diasRestantes <= (int) $regra->dias_antecedencia) {
                                $chave = "regra:{$regra->id}:req:{$req->id}:validade:{$validade->format('Ymd')}";
                                $titulo = $this->renderizarTemplate($regra->titulo_template, $req, [
                                    'prazo_final' => $validade->format('d/m/Y'),
                                    'dias_restantes' => (string) $diasRestantes,
                                ]);
                                $mensagem = $this->renderizarTemplate($regra->mensagem_template, $req, [
                                    'prazo_final' => $validade->format('d/m/Y'),
                                    'dias_restantes' => (string) $diasRestantes,
                                ]);

                                $total += $this->entregar(
                                    requerimento: $req,
                                    titulo: $titulo,
                                    mensagem: $mensagem,
                                    severidade: $regra->severidade,
                                    enviarEmail: (bool) $regra->enviar_email,
                                    notificacaoInterna: (bool) $regra->notificacao_interna,
                                    regra: $regra,
                                    chaveDeduplicacao: $chave
                                );
                            }
                        }
                    }
                });
        }

        return $total;
    }

    private function entregar(
        Requerimento $requerimento,
        string $titulo,
        string $mensagem,
        string $severidade,
        bool $enviarEmail,
        bool $notificacaoInterna,
        ?RegraAlerta $regra,
        ?string $chaveDeduplicacao
    ): int {
        $destinatarioIds = array_values(array_unique(array_filter([
            $requerimento->usuario_id,
            $requerimento->protocolado_por_id,
        ])));

        if (empty($destinatarioIds)) {
            return 0;
        }

        $url = route('requerimentos.cidadao.visualizar', $requerimento->id);
        $enviados = 0;

        foreach ($destinatarioIds as $userId) {
            $chaveUsuario = $chaveDeduplicacao ? "{$chaveDeduplicacao}:u:{$userId}" : null;

            if ($chaveUsuario && NotificacaoCidadao::where('chave_deduplicacao', $chaveUsuario)->exists()) {
                continue;
            }

            if ($notificacaoInterna) {
                NotificacaoCidadao::create([
                    'usuario_id' => $userId,
                    'requerimento_id' => $requerimento->id,
                    'regra_alerta_id' => $regra?->id,
                    'chave_deduplicacao' => $chaveUsuario,
                    'severidade' => $severidade,
                    'titulo' => $titulo,
                    'mensagem' => $mensagem,
                    'url' => $url,
                ]);
            }

            $enviados++;
        }

        if ($enviados > 0 && $enviarEmail) {
            $emails = array_values(array_unique(array_filter([
                $requerimento->usuario?->email,
                $requerimento->protocoladoPor?->email,
            ], fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL) !== false)));

            if (!empty($emails)) {
                try {
                    Mail::to($emails)->send(new AlertaCidadaoMail(
                        requerimento: $requerimento,
                        tituloAlerta: $titulo,
                        mensagemAlerta: $mensagem,
                        severidade: $severidade,
                        urlDestino: $url,
                    ));
                } catch (\Throwable $e) {
                    Log::warning("Falha ao enviar e-mail de alerta para protocolo #{$requerimento->numero_protocolo}: {$e->getMessage()}");
                }
            }
        }

        return $enviados;
    }

    private function renderizarTemplate(string $template, Requerimento $requerimento, array $contexto = []): string
    {
        $prazoFinal = $contexto['prazo_final']
            ?? $requerimento->prazoLimiteComplementacao()?->format('d/m/Y')
            ?? ($requerimento->licenca_validade?->format('d/m/Y') ?? '—');

        $substituicoes = [
            '{protocolo}'      => $requerimento->numero_protocolo ?: (string) $requerimento->id,
            '{objeto}'         => $requerimento->tipo_processo_formatado,
            '{status}'         => $requerimento->status ?? Requerimento::STATUS_PROTOCOLADO,
            '{observacao}'     => $contexto['observacao'] ?? 'Sem observações adicionais.',
            '{documento}'      => $contexto['documento'] ?? 'Documentação complementar',
            '{prazo_final}'    => $prazoFinal,
            '{dias_restantes}' => (string) ($contexto['dias_restantes'] ?? '—'),
            '{licenca}'        => $requerimento->licenca_numero ?? '—',
        ];

        return strtr($template, $substituicoes);
    }
}
