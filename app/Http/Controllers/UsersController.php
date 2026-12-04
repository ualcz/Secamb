<?php

namespace App\Http\Controllers;

use App\Models\Cargo;
use App\Models\Setor;
use App\Models\Usuario;
use App\Support\Auditoria;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UsersController extends Controller
{
    public function index()
    {
        $usuarios = Usuario::with(['cargo', 'setoresSobResponsabilidade'])
            ->where('role', '!=', 'cidadao')
            ->orderBy('nome')
            ->get();
        $cargos = Cargo::where('ativo', true)->orderBy('nome')->get();
        $setores = Setor::where('ativo', true)->orderBy('setor_sigla')->get();

        return view('admin.users.index', compact('usuarios', 'cargos', 'setores'));
    }

    public function create()
    {
        $cargos = Cargo::where('ativo', true)->orderBy('nome')->get();
        $setores = Setor::where('ativo', true)->orderBy('setor_sigla')->get();

        return view('admin.users.register', compact('cargos', 'setores'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nome' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:usuarios,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', 'string', Rule::in(['admin', 'servidor'])],
            'cargo_id' => ['nullable', 'integer', 'exists:cargos,id'],
            'setores' => ['nullable', 'array'],
            'setores.*' => ['integer', 'exists:setores,id'],
        ]);

        $novoUsuario = Usuario::create([
            'nome' => $validated['nome'],
            'email' => $validated['email'],
            'password' => bcrypt($validated['password']),
            'role' => $validated['role'],
            'cargo_id' => $validated['cargo_id'] ?? null,
            'ativo' => true,
        ]);

        if (!empty($validated['setores'])) {
            $novoUsuario->setoresSobResponsabilidade()->sync($validated['setores']);
        }

        Auditoria::registrar('Usuário institucional criado', $novoUsuario, [
            'role' => $novoUsuario->role,
            'cargo_id' => $novoUsuario->cargo_id,
            'email' => $novoUsuario->email,
        ]);

        return redirect()->route('admin.users.index')->with('success', 'Usuário cadastrado com sucesso!');
    }

    public function edit(Usuario $usuario)
    {
        if ($usuario->isCidadao()) {
            abort(404);
        }

        $usuario->load(['cargo', 'setoresSobResponsabilidade']);
        $cargos = Cargo::orderBy('nome')->get();
        $setores = Setor::where('ativo', true)->orderBy('setor_sigla')->get();

        return view('admin.users.edit', compact('usuario', 'cargos', 'setores'));
    }

    public function update(Request $request, Usuario $usuario)
    {
        if ($usuario->isCidadao()) {
            abort(404);
        }

        $validated = $request->validate([
            'nome' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('usuarios', 'email')->ignore($usuario->id)],
            'role' => ['required', 'string', Rule::in(['admin', 'servidor'])],
            'cargo_id' => ['nullable', 'integer', 'exists:cargos,id'],
            'setores' => ['nullable', 'array'],
            'setores.*' => ['integer', 'exists:setores,id'],
            'ativo' => ['nullable', 'boolean'],
        ]);

        $usuario->update([
            'nome' => $validated['nome'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'cargo_id' => $validated['cargo_id'] ?? null,
            'ativo' => $request->has('ativo'),
        ]);

        $usuario->setoresSobResponsabilidade()->sync($validated['setores'] ?? []);

        Auditoria::registrar('Usuário institucional e cargo atualizados', $usuario, [
            'role' => $usuario->role,
            'cargo_id' => $usuario->cargo_id,
            'setores' => $validated['setores'] ?? [],
            'ativo' => $usuario->ativo,
        ]);

        return redirect()->route('admin.users.index')->with('success', 'Usuário e atribuições atualizados com sucesso!');
    }

    public function toggleAtivo(Request $request, Usuario $usuario)
    {
        if ($usuario->isCidadao()) {
            abort(404);
        }

        if ((int) $usuario->id === (int) $request->user()->id) {
            return redirect()
                ->route('admin.users.index')
                ->withErrors(['usuario' => 'Você não pode desativar sua própria conta.']);
        }

        $novoStatus = !$usuario->ativo;
        $usuario->update(['ativo' => $novoStatus]);

        Auditoria::registrar($novoStatus ? 'Usuário reativado' : 'Usuário desativado', $usuario, [
            'ativo' => $novoStatus,
        ]);

        $acao = $novoStatus ? 'ativado' : 'desativado';

        return redirect()
            ->route('admin.users.index')
            ->with('success', "Usuário \"{$usuario->nome}\" {$acao} com sucesso.");
    }
}
