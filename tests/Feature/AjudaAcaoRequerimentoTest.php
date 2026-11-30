<?php

use App\Models\AjudaAcaoRequerimento;
use App\Models\Requerimento;
use App\Models\Setor;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('action help descriptions are loaded from the database for every available action', function () {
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
    AjudaAcaoRequerimento::where('chave', 'status-em-analise-tecnica')->update([
        'titulo' => 'Análise técnica personalizada',
        'descricao' => 'Descrição personalizada cadastrada no banco.',
    ]);

    $response = $this->actingAs($servidor)
        ->get(route('setor.requerimentos.show', [$setor->id, $requerimento->id]))
        ->assertOk()
        ->assertSee('data-ajuda-chave="responder-encaminhamento"', false)
        ->assertSee('data-ajuda-chave="status-em-analise-tecnica"', false)
        ->assertSee('data-ajuda-chave="anexar-documento"', false)
        ->assertSee('data-ajuda-chave="encaminhar"', false)
        ->assertSee('Análise técnica personalizada')
        ->assertSee('data-ajuda-titulo="Pedir documento"', false)
        ->assertSee('data-ajuda-descricao="Descrição personalizada cadastrada no banco."', false);

    expect(substr_count($response->getContent(), 'class="acao-botao-ajuda"'))
        ->toBe(count($requerimento->proximosStatusPossiveis()) + 3);
});
