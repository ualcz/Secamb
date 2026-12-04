<?php

namespace App\Http\Controllers;

use App\Models\RegraAlerta;
use App\Models\Requerimento;
use App\Services\AlertaCidadaoService;
use App\Support\Auditoria;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminAlertaController extends Controller
{
    public function index()
    {
        $regras = RegraAlerta::orderByDesc('ativo')->orderBy('nome')->get();
        $gatilhos = RegraAlerta::GATILHOS;
        $severidades = RegraAlerta::SEVERIDADES;

        return view('admin.alertas.index', compact('regras', 'gatilhos', 'severidades'));
    }

    public function create()
    {
        $regra = new RegraAlerta([
            'ativo' => true,
            'enviar_email' => true,
            'notificacao_interna' => true,
            'severidade' => 'aviso',
        ]);
        $gatilhos = RegraAlerta::GATILHOS;
        $severidades = RegraAlerta::SEVERIDADES;
        $statusDisponiveis = Requerimento::STATUS_DISPONIVEIS;

        return view('admin.alertas.form', compact('regra', 'gatilhos', 'severidades', 'statusDisponiveis'));
    }

    public function store(Request $request)
    {
        $validated = $this->validar($request);

        $statusAlvo = $validated['gatilho'] === 'status_alterado'
            ? array_values(array_unique($validated['status_alvo'] ?? []))
            : [];

        $regra = RegraAlerta::create([
            'nome' => trim($validated['nome']),
            'gatilho' => $validated['gatilho'],
            'status_alvo' => !empty($statusAlvo) ? $statusAlvo : null,
            'dias_antecedencia' => $validated['dias_antecedencia'] ?? null,
            'severidade' => $validated['severidade'],
            'titulo_template' => trim($validated['titulo_template']),
            'mensagem_template' => trim($validated['mensagem_template']),
            'enviar_email' => $request->has('enviar_email'),
            'notificacao_interna' => $request->has('notificacao_interna'),
            'ativo' => $request->has('ativo'),
        ]);

        Auditoria::registrar('Regra de alerta criada', $regra, [
            'gatilho' => $regra->gatilho,
            'dias_antecedencia' => $regra->dias_antecedencia,
        ]);

        return redirect()
            ->route('admin.alertas.index')
            ->with('success', "Regra de alerta \"{$regra->nome}\" criada com sucesso.");
    }

    public function edit(RegraAlerta $regra)
    {
        $gatilhos = RegraAlerta::GATILHOS;
        $severidades = RegraAlerta::SEVERIDADES;
        $statusDisponiveis = Requerimento::STATUS_DISPONIVEIS;

        return view('admin.alertas.form', compact('regra', 'gatilhos', 'severidades', 'statusDisponiveis'));
    }

    public function update(Request $request, RegraAlerta $regra)
    {
        $validated = $this->validar($request);

        $statusAlvo = $validated['gatilho'] === 'status_alterado'
            ? array_values(array_unique($validated['status_alvo'] ?? []))
            : [];

        $regra->update([
            'nome' => trim($validated['nome']),
            'gatilho' => $validated['gatilho'],
            'status_alvo' => !empty($statusAlvo) ? $statusAlvo : null,
            'dias_antecedencia' => $validated['dias_antecedencia'] ?? null,
            'severidade' => $validated['severidade'],
            'titulo_template' => trim($validated['titulo_template']),
            'mensagem_template' => trim($validated['mensagem_template']),
            'enviar_email' => $request->has('enviar_email'),
            'notificacao_interna' => $request->has('notificacao_interna'),
            'ativo' => $request->has('ativo'),
        ]);

        Auditoria::registrar('Regra de alerta atualizada', $regra, [
            'gatilho' => $regra->gatilho,
            'ativo' => $regra->ativo,
        ]);

        return redirect()
            ->route('admin.alertas.index')
            ->with('success', "Regra de alerta \"{$regra->nome}\" atualizada.");
    }

    public function executarAgora(AlertaCidadaoService $service)
    {
        $disparados = $service->processarAlertasAgendados();

        Auditoria::registrar('Processamento manual de alertas agendados', null, [
            'alertas_disparados' => $disparados,
        ]);

        return redirect()
            ->route('admin.alertas.index')
            ->with('success', "Verificação executada: {$disparados} alerta(s) enviado(s) aos cidadãos.");
    }

    public function destroy(RegraAlerta $regra)
    {
        $nome = $regra->nome;
        Auditoria::registrar('Regra de alerta excluída', $regra, ['nome' => $nome]);
        $regra->delete();

        return redirect()
            ->route('admin.alertas.index')
            ->with('success', "Regra de alerta \"{$nome}\" excluída.");
    }

    private function validar(Request $request): array
    {
        return $request->validate([
            'nome' => 'required|string|max:150',
            'gatilho' => ['required', Rule::in(array_keys(RegraAlerta::GATILHOS))],
            'status_alvo' => 'nullable|array',
            'status_alvo.*' => ['string', Rule::in(Requerimento::STATUS_DISPONIVEIS)],
            'dias_antecedencia' => [
                Rule::requiredIf(fn () => in_array($request->input('gatilho'), ['complementacao_vencendo', 'licenca_vencendo'], true)),
                'nullable',
                'integer',
                'min:1',
                'max:365',
            ],
            'severidade' => ['required', Rule::in(array_keys(RegraAlerta::SEVERIDADES))],
            'titulo_template' => 'required|string|max:255',
            'mensagem_template' => 'required|string|max:3000',
        ]);
    }
}
