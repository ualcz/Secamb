<?php

use App\Models\AjudaAcaoRequerimento;
use App\Models\Requerimento;
use App\Models\Setor;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('action-button help content and hover titles are loaded from the database', function () {
    $cidadao = Usuario::create([
        'nome' => 'Maria de Souza',
        'email' => 'maria@example.com',
        'password' => Hash::make('password'),
        'role' => 'cidadao',
        'ativo' => true,
    ]);
    $servidor = Usuario::create([
        'nome' => 'Servidor Ambiental',
        'email' => 'servidor@example.com',
        'password' => Hash::make('password'),
        'role' => 'servidor',
        'ativo' => true,
    ]);
    $setor = Setor::create([
        'setor_sigla' => 'SEMA',
        'setor_nome' => 'Secretaria de Meio Ambiente',
        'ativo' => true,
        'is_interno' => false,
    ]);
    $setorRetorno = Setor::create([
        'setor_sigla' => 'OBRAS',
        'setor_nome' => 'Secretaria de Obras',
        'ativo' => true,
        'is_interno' => true,
    ]);
    $servidor->setoresSobResponsabilidade()->attach($setor->id);

    $requerimento = Requerimento::create([
        'usuario_id' => $cidadao->id,
        'setor_id' => $setor->id,
        'setor_retorno_id' => $setorRetorno->id,
        'objetoDoRequerimento' => 'Licença de Instalação',
        'status' => Requerimento::STATUS_EM_ANALISE,
    ]);
    AjudaAcaoRequerimento::where('chave', 'anexar-documento')->update([
        'titulo' => 'Juntada documental personalizada',
        'descricao' => 'Descrição personalizada cadastrada no banco.',
    ]);

    $response = $this->actingAs($servidor)
        ->get(route('setor.requerimentos.show', [$setor->id, $requerimento->id]))
        ->assertOk()
        ->assertSee('data-ajuda-chave="responder-encaminhamento"', false)
        ->assertSee('data-ajuda-chave="anexar-documento"', false)
        ->assertSee('title="Descrição personalizada cadastrada no banco."', false)
        ->assertSee('data-ajuda-chave="encaminhar"', false)
        ->assertSee('data-ajuda-titulo="Juntada documental personalizada"', false)
        ->assertSee('data-ajuda-descricao="Descrição personalizada cadastrada no banco."', false);

    expect(substr_count($response->getContent(), 'class="acao-botao-ajuda"'))
        ->toBe(count($requerimento->proximosStatusPossiveis()) + 3);
});
