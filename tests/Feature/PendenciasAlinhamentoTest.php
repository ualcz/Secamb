<?php

use App\Models\AssuntoRequerimento;
use App\Models\Empreendimento;
use App\Models\Requerimento;
use App\Models\Setor;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('consulta admin e dashboard do setor filtram por solicitante ou protocolo sem erro de matricula', function () {
    $admin = Usuario::create([
        'nome' => 'Admin SECAMB',
        'email' => 'admin@example.com',
        'password' => Hash::make('password'),
        'role' => 'admin',
        'ativo' => true,
    ]);
    $servidor = Usuario::create([
        'nome' => 'Servidor Setor',
        'email' => 'servidor@example.com',
        'password' => Hash::make('password'),
        'role' => 'servidor',
        'ativo' => true,
    ]);
    $cidadao = Usuario::create([
        'nome' => 'Carlos Ambiental',
        'email' => 'carlos@example.com',
        'cpf' => '529.982.247-25',
        'password' => Hash::make('password'),
        'role' => 'cidadao',
        'ativo' => true,
    ]);
    $setor = Setor::create([
        'setor_sigla' => 'SECAMB',
        'setor_nome' => 'Secretaria de Meio Ambiente',
        'ativo' => true,
        'is_interno' => false,
    ]);
    $servidor->setoresSobResponsabilidade()->attach($setor->id);

    $requerimento = Requerimento::create([
        'usuario_id' => $cidadao->id,
        'setor_id' => $setor->id,
        'numero_protocolo' => '2026/999',
        'objetoDoRequerimento' => 'Licença de Operação',
        'status' => Requerimento::STATUS_PROTOCOLADO,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.consultar-requerimentos', ['solicitante' => 'Carlos']))
        ->assertOk()
        ->assertSee('2026/999')
        ->assertSee('Carlos Ambiental');

    $this->actingAs($servidor)
        ->get(route('setor.responsavel.dashboard', ['setor_id' => $setor->id, 'solicitante' => '2026/999']))
        ->assertOk()
        ->assertSee('2026/999');
});

test('usuario consegue buscar empreendimento por CNPJ e solicitar representacao legal', function () {
    $criador = Usuario::create([
        'nome' => 'Criador Empresa',
        'email' => 'criador@example.com',
        'password' => Hash::make('password'),
        'role' => 'cidadao',
        'ativo' => true,
    ]);
    $representante = Usuario::create([
        'nome' => 'Novo Representante',
        'email' => 'rep@example.com',
        'password' => Hash::make('password'),
        'role' => 'cidadao',
        'ativo' => true,
    ]);
    $empreendimento = Empreendimento::create([
        'usuario_id' => $criador->id,
        'nome' => 'Mineradora Chapada Ltda',
        'cnpj' => '11.222.333/0001-81',
        'ativo' => true,
    ]);

    $this->actingAs($representante)
        ->get(route('empreendimentos.buscar', ['cnpj' => '11222333000181']))
        ->assertOk()
        ->assertSee('Mineradora Chapada Ltda')
        ->assertSee('Solicitar Representação Legal');

    $this->post(route('empreendimentos.vincular', $empreendimento->id), [
        'termo_aceito' => '1',
    ])->assertRedirect(route('empreendimentos.index'));

    expect($representante->fresh()->podeGerenciarEmpreendimento($empreendimento))->toBeTrue();
});

test('perfil tecnico nao e tratado como servidor e acessa rotas do requerente', function () {
    $tecnico = Usuario::create([
        'nome' => 'Tecnico Externo',
        'email' => 'tecnico@example.com',
        'password' => Hash::make('password'),
        'role' => 'tecnico',
        'ativo' => true,
    ]);

    expect($tecnico->isServidor())->toBeFalse()
        ->and($tecnico->isCidadao())->toBeTrue();

    $this->post('/login', [
        'email' => 'tecnico@example.com',
        'password' => 'password',
    ])->assertRedirect(route('requerimentos.cidadao.meusRequerimentos'));

    $this->get(route('admin.consultar-requerimentos'))
        ->assertForbidden();
});

test('reordenar assuntos respeita permissao do setor e nao cruza ordens entre setores', function () {
    $servidor = Usuario::create([
        'nome' => 'Servidor Setor A',
        'email' => 'serva@example.com',
        'password' => Hash::make('password'),
        'role' => 'servidor',
        'ativo' => true,
    ]);
    $setorA = Setor::create(['setor_sigla' => 'SEMA', 'setor_nome' => 'Setor A', 'ativo' => true]);
    $setorB = Setor::create(['setor_sigla' => 'FISC', 'setor_nome' => 'Setor B', 'ativo' => true]);
    $servidor->setoresSobResponsabilidade()->attach($setorA->id);

    $assuntoA1 = AssuntoRequerimento::create(['setor_id' => $setorA->id, 'descricao' => 'A1', 'ordem' => 1, 'ativo' => true]);
    $assuntoB = AssuntoRequerimento::create(['setor_id' => $setorB->id, 'descricao' => 'B', 'ordem' => 2, 'ativo' => true]);
    $assuntoA2 = AssuntoRequerimento::create(['setor_id' => $setorA->id, 'descricao' => 'A2', 'ordem' => 3, 'ativo' => true]);

    $this->actingAs($servidor)
        ->post(route('admin.reordenarAssunto', [$assuntoA1->id, 'down']))
        ->assertRedirect();

    expect($assuntoA1->fresh()->ordem)->toBe(3)
        ->and($assuntoA2->fresh()->ordem)->toBe(1)
        ->and($assuntoB->fresh()->ordem)->toBe(2);

    $this->actingAs($servidor)
        ->post(route('admin.reordenarAssunto', [$assuntoB->id, 'up']))
        ->assertForbidden();
});

test('gerar comprovante bloqueia terceiros e retorna pdf para o titular', function () {
    $titular = Usuario::create([
        'nome' => 'Titular Processo',
        'email' => 'titular@example.com',
        'password' => Hash::make('password'),
        'role' => 'cidadao',
        'ativo' => true,
    ]);
    $terceiro = Usuario::create([
        'nome' => 'Outro Cidadao',
        'email' => 'outro@example.com',
        'password' => Hash::make('password'),
        'role' => 'cidadao',
        'ativo' => true,
    ]);
    $setor = Setor::create(['setor_sigla' => 'SECAMB', 'setor_nome' => 'SECAMB', 'ativo' => true]);
    $requerimento = Requerimento::create([
        'usuario_id' => $titular->id,
        'setor_id' => $setor->id,
        'numero_protocolo' => '2026/77',
        'objetoDoRequerimento' => 'Licença Prévia (LP)',
        'descricao' => 'Descrição específica do processo',
        'status' => Requerimento::STATUS_PROTOCOLADO,
    ]);

    $this->actingAs($terceiro)
        ->get(route('requerimentos.gerar-comprovante', $requerimento->id))
        ->assertForbidden();

    $this->actingAs($titular)
        ->get(route('requerimentos.gerar-comprovante', $requerimento->id))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');
});
