<?php

namespace App\Http\Controllers;

use App\Models\Cargo;
use App\Models\ConfiguracaoSistema;
use App\Support\Auditoria;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminCargoController extends Controller
{
    public function index()
    {
        $cargos = Cargo::withCount('usuarios')->orderBy('nome')->get();
        $permissoesCatalogo = Cargo::PERMISSOES_DISPONIVEIS;

        return view('admin.cargos.index', compact('cargos', 'permissoesCatalogo'));
    }

    public function prazos()
    {
        $config = ConfiguracaoSistema::atual();

        return view('admin.prazos.index', compact('config'));
    }

    public function create()
    {
        $cargo = new Cargo(['ativo' => true, 'permissoes' => []]);
        $permissoesCatalogo = Cargo::PERMISSOES_DISPONIVEIS;

        return view('admin.cargos.form', compact('cargo', 'permissoesCatalogo'));
    }

    public function store(Request $request)
    {
        $chavesValidas = array_keys(Cargo::PERMISSOES_DISPONIVEIS);

        $validated = $request->validate([
            'nome' => 'required|string|max:120',
            'descricao' => 'nullable|string|max:500',
            'permissoes' => 'required|array|min:1',
            'permissoes.*' => ['required', 'string', Rule::in($chavesValidas)],
            'ativo' => 'nullable|boolean',
        ], [
            'permissoes.required' => 'Selecione pelo menos uma permissão para o cargo.',
            'permissoes.min' => 'Selecione pelo menos uma permissão para o cargo.',
        ]);

        $slugBase = Str::slug($validated['nome']) ?: 'cargo';
        $slug = $slugBase;
        $i = 2;
        while (Cargo::where('slug', $slug)->exists()) {
            $slug = "{$slugBase}-{$i}";
            $i++;
        }

        $cargo = Cargo::create([
            'nome' => trim($validated['nome']),
            'slug' => $slug,
            'descricao' => !empty($validated['descricao']) ? trim($validated['descricao']) : null,
            'permissoes' => array_values(array_unique($validated['permissoes'])),
            'ativo' => $request->boolean('ativo', true),
        ]);

        Auditoria::registrar('Cargo criado', $cargo, [
            'nome' => $cargo->nome,
            'permissoes' => $cargo->permissoes,
        ]);

        return redirect()
            ->route('admin.cargos.index')
            ->with('success', "Cargo \"{$cargo->nome}\" criado com sucesso.");
    }

    public function edit(Cargo $cargo)
    {
        $permissoesCatalogo = Cargo::PERMISSOES_DISPONIVEIS;

        return view('admin.cargos.form', compact('cargo', 'permissoesCatalogo'));
    }

    public function update(Request $request, Cargo $cargo)
    {
        $chavesValidas = array_keys(Cargo::PERMISSOES_DISPONIVEIS);

        $validated = $request->validate([
            'nome' => 'required|string|max:120',
            'descricao' => 'nullable|string|max:500',
            'permissoes' => 'required|array|min:1',
            'permissoes.*' => ['required', 'string', Rule::in($chavesValidas)],
            'ativo' => 'nullable|boolean',
        ], [
            'permissoes.required' => 'Selecione pelo menos uma permissão para o cargo.',
            'permissoes.min' => 'Selecione pelo menos uma permissão para o cargo.',
        ]);

        $cargo->update([
            'nome' => trim($validated['nome']),
            'descricao' => !empty($validated['descricao']) ? trim($validated['descricao']) : null,
            'permissoes' => array_values(array_unique($validated['permissoes'])),
            'ativo' => $request->has('ativo'),
        ]);

        Auditoria::registrar('Permissões do cargo atualizadas', $cargo, [
            'nome' => $cargo->nome,
            'permissoes' => $cargo->permissoes,
            'ativo' => $cargo->ativo,
        ]);

        return redirect()
            ->route('admin.cargos.index')
            ->with('success', "Cargo \"{$cargo->nome}\" atualizado com sucesso.");
    }

    public function destroy(Cargo $cargo)
    {
        if ($cargo->usuarios()->exists()) {
            return redirect()
                ->route('admin.cargos.index')
                ->withErrors(['cargo' => "Não é possível excluir o cargo \"{$cargo->nome}\" porque existem usuários vinculados a ele."]);
        }

        $nome = $cargo->nome;
        Auditoria::registrar('Cargo excluído', $cargo, ['nome' => $nome]);
        $cargo->delete();

        return redirect()
            ->route('admin.cargos.index')
            ->with('success', "Cargo \"{$nome}\" excluído com sucesso.");
    }

    public function atualizarModoOperacao(Request $request)
    {
        $validated = $request->validate([
            'modo_operacao' => ['required', Rule::in([ConfiguracaoSistema::MODO_ENXUTO, ConfiguracaoSistema::MODO_HIERARQUICO])],
            'bloquear_autohomologacao' => 'nullable|boolean',
            'prazo_padrao_complementacao_dias' => 'required|integer|min:1|max:365',
            'nome_prefeitura' => 'nullable|string|max:180',
            'sigla_orgao' => 'nullable|string|max:40',
        ]);

        $config = ConfiguracaoSistema::atual();
        $config->update([
            'modo_operacao' => $validated['modo_operacao'],
            'bloquear_autohomologacao' => $request->has('bloquear_autohomologacao'),
            'prazo_padrao_complementacao_dias' => (int) $validated['prazo_padrao_complementacao_dias'],
            'nome_prefeitura' => trim((string) ($validated['nome_prefeitura'] ?? '')) ?: $config->nome_prefeitura,
            'sigla_orgao' => trim((string) ($validated['sigla_orgao'] ?? '')) ?: $config->sigla_orgao,
        ]);

        Auditoria::registrar('Configuração operacional da prefeitura atualizada', $config, [
            'modo_operacao' => $config->modo_operacao,
            'bloquear_autohomologacao' => $config->bloquear_autohomologacao,
            'prazo_padrao_complementacao_dias' => $config->prazo_padrao_complementacao_dias,
        ]);

        return redirect()
            ->route('admin.prazos.index')
            ->with('success', 'Prazos e estrutura operacional atualizados com sucesso.');
    }
}
