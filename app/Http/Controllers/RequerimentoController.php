<?php

namespace App\Http\Controllers;

use App\Models\Requerimento;
use App\Models\RequerimentoRascunho;
use Illuminate\Http\Request;
use App\Models\Setor;
use App\Services\DocumentoRequerimentoService;
use App\Support\Auditoria;
use App\Support\CaracterizacaoEmpreendimento;
use Illuminate\Support\Facades\DB;

class RequerimentoController extends Controller
{
    public function create(Request $request)
    {
        $modelos = Setor::obterSetoresFormatados();

        // Define o setor selecionado via query string (?setor=...)
        $setorParam = $request->query('setor', $request->query('modelo'));
        $modeloAtivo = null;

        if ($setorParam) {
            if (isset($modelos[$setorParam])) {
                $modeloAtivo = $modelos[$setorParam];
            } else {
                foreach ($modelos as $mod) {
                    if (strcasecmp($mod['setor_sigla'], $setorParam) === 0) {
                        $modeloAtivo = $mod;
                        break;
                    }
                }
            }
        }

        // Se o setor selecionado não estiver disponível, usa o primeiro setor público ativo
        if (!$modeloAtivo) {
            $modeloAtivo = !empty($modelos) ? reset($modelos) : null;
        }

        $modeloChave = $modeloAtivo['id'] ?? null;
        $setorDestino = [
            'nome' => $modeloAtivo['setor_nome'] ?? 'Setor Responsável',
            'email' => $modeloAtivo['email'] ?? 'meioambiente@seabra.ba.gov.br',
        ];

        // Carrega os empreendimentos do usuário para vincular à solicitação
        $empreendimentos = $request->user()->todosEmpreendimentos()
            ->with('criador:id,nome,email,cpf,cnpj,celular,tipo_registro')
            ->get();
        $processosAnteriores = Requerimento::query()
            ->whereIn('empreendimento_id', $empreendimentos->pluck('id'))
            ->whereIn('status', [
                Requerimento::STATUS_DEFERIDO,
                Requerimento::STATUS_LICENCA_EMITIDA,
            ])
            ->latest()
            ->get(['id', 'empreendimento_id', 'numero_protocolo', 'objetoDoRequerimento', 'licenca_numero', 'licenca_validade']);
        $empreendimentoSelecionadoId = $request->query('empreendimento_id');
        $objetosValidos = array_values($modeloAtivo['objetos'] ?? []);
        $objetoSelecionado = $request->query('objeto');
        if ($objetoSelecionado !== 'outro' && !in_array($objetoSelecionado, $objetosValidos, true)) {
            $objetoSelecionado = null;
        }

        $objetosComRascunho = $modeloAtivo
            ? RequerimentoRascunho::where('usuario_id', $request->user()->id)
                ->where('setor_id', $modeloAtivo['id'])
                ->pluck('objeto_chave')
                ->filter(fn ($objeto) => $objeto === 'outro' || in_array($objeto, $objetosValidos, true))
                ->values()
                ->all()
            : [];
        return view('requerimentos.form', compact(
            'modelos',
            'modeloChave',
            'modeloAtivo',
            'setorDestino',
            'empreendimentos',
            'processosAnteriores',
            'empreendimentoSelecionadoId',
            'objetosComRascunho',
            'objetoSelecionado'
        ));
    }

    //Método para mostrar requerimentos que já foram realizados pelo usuário;
    public function index(Request $request)
    {
        //Implementação da lógica de que o usuário logado só pode ver os seus próprios requerimentos;
        //Uso de chave estrangeira na tabela requerimentos;
        $usuario = $request->user();
        $empreendimentosAcompanhados = $usuario->todosEmpreendimentos()->select('empreendimentos.id');
        $query = Requerimento::with('empreendimento')
            ->where(function ($query) use ($usuario, $empreendimentosAcompanhados) {
                $query->where('usuario_id', $usuario->id)
                    ->orWhereIn('empreendimento_id', $empreendimentosAcompanhados);
            });

        if ($request->filled('busca')) {
            $busca = $request->input('busca');
            $query->where(function($q) use ($busca) {
                $q->where('objetoDoRequerimento', 'LIKE', '%' . $busca . '%')
                  ->orWhere('numero_protocolo', 'LIKE', '%' . $busca . '%')
                  ->orWhere('status', 'LIKE', '%' . $busca . '%');

            });
        }
        if ($request->filled('objetoDoRequerimento')) {
            $query->where('objetoDoRequerimento', 'LIKE', '%' . $request->input('objetoDoRequerimento') . '%');
        }
        if ($request->filled('status')) {
            $statusFiltro = $request->input('status');
            if (strcasecmp($statusFiltro, 'Protocolado') === 0) {
                $query->where('status', Requerimento::STATUS_PROTOCOLADO);
            } else {
                $query->where('status', 'LIKE', '%' . $statusFiltro . '%');
            }
        }
        if ($request->filled('numero_protocolo')) {
            $query->where('numero_protocolo', 'LIKE', '%' . $request->input('numero_protocolo') . '%');
        }

        $requerimentos = $query->orderByRaw("CASE WHEN LOWER(status) = 'indeferido' THEN 0 ELSE 1 END")
                               ->latest()
                               ->get();
        return view('requerimentos.meusRequerimentos', compact('requerimentos'));
    }
    public function show(Requerimento $requerimento)
    {
        $donoId = $requerimento->usuario_id ?? $requerimento->user_id;
        if ((int) $donoId !== (int) auth()->id() && !auth()->user()->podeAcompanharRequerimento($requerimento)) {
            abort(403, 'Acesso não autorizado.');
        }

        if ($requerimento->registrarCienciaComplementacao()) {
            Auditoria::registrar('Ciência eletrônica de complementação registrada', $requerimento);
        }
        if ($requerimento->registrarCienciaIndeferimento()) {
            Auditoria::registrar('Ciência eletrônica de decisão registrada', $requerimento);
        }

        $requerimento->load(['usuario.endereco', 'assunto', 'historicos.usuario', 'historicos.setor', 'historicos.documentos', 'empreendimento', 'requerimentoOrigem']);
        return view('requerimentos.show', compact('requerimento'));
    }

    public function showHistorico($id)
    {
        $requerimento = Requerimento::with([
            'historicos.usuario',
            'historicos.setor',
            'historicos.documentos',
            'usuario.endereco',
            'setor',
            'empreendimento'
        ])->findOrFail($id);
        $user = auth()->user();
        if ($user && $user->ehResponsavelDoSetor($requerimento->setor_id)) {
            return redirect()->route('setor.requerimentos.show', [
                'setor'        => $requerimento->setor_id,
                'requerimento' => $requerimento->id,
            ]);
        }
        $historicos = $requerimento->historicos;
        return view('admin.historico', compact('requerimento', 'historicos'));
    }

    public function atualizarCaracterizacao(Request $request, Requerimento $requerimento)
    {
        $validated = $request->validate(
            CaracterizacaoEmpreendimento::rules(),
            CaracterizacaoEmpreendimento::mensagens()
        );

        $requerimento->update([
            'caracterizacao_empreendimento' => CaracterizacaoEmpreendimento::persistir($validated),
        ]);

        Auditoria::registrar('Caracterização ambiental da solicitação atualizada', $requerimento);

        return redirect()
            ->route('admin.historico', $requerimento)
            ->with('success', 'Caracterização da solicitação atualizada.');
    }

    public function protocolarRecurso(Request $request, Requerimento $requerimento)
    {
        if (!auth()->user()->podeAcompanharRequerimento($requerimento)) {
            abort(403, 'Acesso não autorizado.');
        }

        if (!$requerimento->podeProtocolarRecurso()) {
            $mensagem = 'O prazo para recurso administrativo encerrou ou este processo não admite recurso nesta etapa.';
            if ($request->expectsJson()) {
                abort(409, $mensagem);
            }

            return redirect()
                ->route('requerimentos.cidadao.visualizar', $requerimento)
                ->with('erro', $mensagem);
        }

        $validated = $request->validate([
            'fundamentacao_recurso' => 'required|string|max:5000',
            'arquivos' => 'nullable|array|max:10',
            'arquivos.*' => 'file|max:51200',
        ], [
            'fundamentacao_recurso.required' => 'Informe as razões do recurso administrativo.',
        ]);

        $novoHistorico = DB::transaction(function () use ($requerimento, $validated) {
            $atual = Requerimento::query()->lockForUpdate()->findOrFail($requerimento->id);
            if (!$atual->podeProtocolarRecurso()) {
                abort(409, 'Este processo não admite mais o protocolo de recurso.');
            }

            $atual->update([
                'status' => Requerimento::STATUS_EM_RECURSO,
                'recurso_enviado_em' => now(),
            ]);

            return \App\Models\HistoricoRequerimento::create([
                'requerimento_id' => $atual->id,
                'user_id' => auth()->id() ?? $atual->usuario_id,
                'status' => Requerimento::STATUS_EM_RECURSO,
                'observacao' => "[Recurso Administrativo]\n" . trim($validated['fundamentacao_recurso']),
            ]);
        });

        $arquivos = $request->file('arquivos', []);
        if (!empty($arquivos)) {
            app(DocumentoRequerimentoService::class)->salvarArquivos(
                requerimento: $requerimento,
                historico: $novoHistorico,
                arquivos: is_array($arquivos) ? $arquivos : [$arquivos],
                usuario: auth()->user(),
                titulo: 'Peça de Recurso Administrativo'
            );
        }

        $requerimento->notificarPartes(
            mensagem: $validated['fundamentacao_recurso'],
            remetente: 'cidadao',
            arquivos: is_array($arquivos) ? $arquivos : [$arquivos]
        );

        Auditoria::registrar('Recurso administrativo protocolado', $requerimento);

        return redirect()
            ->route('requerimentos.cidadao.visualizar', $requerimento)
            ->with('success', 'Recurso administrativo protocolado e encaminhado para análise do setor.');
    }

    public function reenviarRequerimento(Request $request, Requerimento $requerimento)
    {
        if (!auth()->user()->podeAcompanharRequerimento($requerimento)) {
            abort(403, 'Acesso não autorizado.');
        }

        if ($requerimento->status !== Requerimento::STATUS_AGUARDANDO_COMPLEMENTACAO) {
            $mensagem = 'Este processo não está mais aguardando complementação. Atualize a página para consultar a situação atual.';

            if ($request->expectsJson()) {
                abort(409, $mensagem);
            }

            return redirect()
                ->route('requerimentos.cidadao.visualizar', $requerimento)
                ->with('erro', $mensagem);
        }

        $validated = $request->validate([
            'motivo_correcao' => 'required|string|max:3000',
            'arquivos'        => 'required|array|min:1',
            'arquivos.*'      => 'required|file|max:51200',
        ]);
        $requerimento->update([
            'status' => Requerimento::STATUS_EM_ANALISE,
            'data_devolucao' => null,
            'data_ciencia_complementacao' => null,
            'prazo_prorrogado_dias' => 0,
            'motivo_prorrogacao' => null,
        ]);

        $arquivos = $request->file('arquivos', []);

        $novoHistorico = \App\Models\HistoricoRequerimento::create([
            'requerimento_id'           => $requerimento->id,
            'user_id'                   => auth()->id() ?? $requerimento->usuario_id,
            'status'                    => $requerimento->status,
            'observacao'                => $validated['motivo_correcao'],
            'solicita_novo_documento'   => false,
            'nome_documento_solicitado' => null,
        ]);

        // Salva os documentos enviados vinculados ao histórico
        if (!empty($arquivos)) {
            $ultimoHistorico = $requerimento->historicos()->reorder()->latest('created_at')->first();
            $titulo = $ultimoHistorico?->nome_documento_solicitado ?? 'Documento de Complementação';
            app(DocumentoRequerimentoService::class)->salvarArquivos(
                requerimento: $requerimento,
                historico: $novoHistorico,
                arquivos: is_array($arquivos) ? $arquivos : [$arquivos],
                usuario: auth()->user(),
                titulo: $titulo
            );
        }

        $requerimento->notificarPartes(
            mensagem: $validated['motivo_correcao'],
            remetente: 'cidadao',
            arquivos: is_array($arquivos) ? $arquivos : [$arquivos]
        );

        Auditoria::registrar('Complementação enviada pelo solicitante', $requerimento);

        return redirect()
            ->back()
            ->with('success', 'Correção e novos documentos enviados ao setor com sucesso!');
    }
}
