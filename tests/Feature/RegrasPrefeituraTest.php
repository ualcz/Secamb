<?php

use App\Models\Empreendimento;
use App\Models\Requerimento;
use App\Models\Setor;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;

uses(RefreshDatabase::class);

function dadosCaracterizacaoMinima(array $extra = []): array
{
    return array_merge([
        'bacia_hidrografica' => 'Paraguaçu',
        'recurso_hidrico' => 'Riacho Seco',
        'latitude' => '-12.41',
        'longitude' => '-41.77',
        'unidade_conservacao_resposta' => 'nao',
        'licenca_anterior' => 'nao',
        'processo_semma' => 'nao',
        'pendencia_ambiental' => 'nao',
    ], $extra);
}

test('cpf e tipo de cadastro ficam bloqueados apos vinculo ou protocolo, mantendo edicao de contato e endereco', function () {
    $cidadao = Usuario::create([
        'tipo_registro' => 'fisica',
        'nome' => 'Ana Souza',
        'cpf' => '529.982.247-25',
        'email' => 'ana@example.com',
        'celular' => '(75) 99999-1111',
        'password' => Hash::make('password'),
        'role' => 'cidadao',
        'ativo' => true,
    ]);

    Empreendimento::create([
        'usuario_id' => $cidadao->id,
        'nome' => 'Cerâmica Seabra',
    ]);

    $this->actingAs($cidadao)
        ->from(route('perfil.edit'))
        ->put(route('perfil.update'), [
            'tipo_registro' => 'fisica',
            'nome' => 'Ana Souza Silva',
            'cpf' => '111.444.777-35',
            'email' => 'ana@example.com',
            'celular' => '(75) 98888-2222',
            'cep' => '46900-000',
            'rua' => 'Rua Nova',
            'bairro' => 'Centro',
            'cidade' => 'Seabra',
            'estado' => 'BA',
        ])
        ->assertRedirect(route('perfil.edit'))
        ->assertSessionHasErrors('geral');

    expect($cidadao->fresh()->cpf)->toBe('529.982.247-25');

    $this->actingAs($cidadao)
        ->put(route('perfil.update'), [
            'tipo_registro' => 'fisica',
            'nome' => 'Ana Souza Silva',
            'cpf' => '529.982.247-25',
            'email' => 'ana.nova@example.com',
            'celular' => '(75) 98888-2222',
            'cep' => '46900-000',
            'rua' => 'Rua Nova',
            'bairro' => 'Centro',
            'cidade' => 'Salvador',
            'estado' => 'BA',
        ])
        ->assertRedirect(route('perfil.index'));

    expect($cidadao->fresh()->email)->toBe('ana.nova@example.com')
        ->and($cidadao->fresh()->endereco->cidade)->toBe('Salvador');
});

test('cadastro de usuario aceita municipio e uf fora de Seabra', function () {
    $this->post(route('register.submit'), [
        'tipo_registro' => 'fisica',
        'nome' => 'Consultor Externo',
        'cpf' => '529.982.247-25',
        'email' => 'consultor@example.com',
        'endereco' => 'Av. Paralela, 100',
        'bairro' => 'Imbuí',
        'cidade' => 'Salvador',
        'estado' => 'ba',
        'cep' => '41720-000',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertRedirect(route('login'));

    $usuario = Usuario::where('email', 'consultor@example.com')->firstOrFail();
    expect($usuario->endereco->cidade)->toBe('Salvador')
        ->and($usuario->endereco->estado)->toBe('BA');
});

test('bloqueia processo ativo duplicado e exige licenca anterior para RLO', function () {
    Mail::fake();
    Storage::fake('local');

    $cidadao = Usuario::create([
        'tipo_registro' => 'fisica',
        'nome' => 'Maria Titular',
        'email' => 'maria@example.com',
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
    $empreendimento = Empreendimento::create([
        'usuario_id' => $cidadao->id,
        'nome' => 'Indústria Teste',
    ]);

    $this->actingAs($cidadao)
        ->post(route('cidadao.enviar-email'), array_merge([
            'setor_id' => $setor->id,
            'empreendimento_id' => $empreendimento->id,
            'objeto' => 'Licença de Operação (LO)',
            'motivo' => 'Primeiro protocolo.',
            'aceite_declaracao' => '1',
        ], dadosCaracterizacaoMinima()))
        ->assertRedirect(route('requerimentos.cidadao.meusRequerimentos'));

    $this->from(route('requerimentos.cidadao.novo', ['setor' => $setor->id]))
        ->post(route('cidadao.enviar-email'), array_merge([
            'setor_id' => $setor->id,
            'empreendimento_id' => $empreendimento->id,
            'objeto' => 'Licença de Operação (LO)',
            'motivo' => 'Protocolo duplicado.',
            'aceite_declaracao' => '1',
        ], dadosCaracterizacaoMinima()))
        ->assertSessionHasErrors('objetoDoRequerimento');

    $this->from(route('requerimentos.cidadao.novo', ['setor' => $setor->id]))
        ->post(route('cidadao.enviar-email'), array_merge([
            'setor_id' => $setor->id,
            'empreendimento_id' => $empreendimento->id,
            'objeto' => 'Renovação de Licença de Operação (RLO)',
            'motivo' => 'Sem licença prévia.',
            'aceite_declaracao' => '1',
        ], dadosCaracterizacaoMinima()))
        ->assertSessionHasErrors('licenca_anterior');

    expect(Requerimento::count())->toBe(1);
});

test('ciencia eletronica e prorrogacao adiam arquivamento automatico de complementacao', function () {
    Mail::fake();

    $cidadao = Usuario::create([
        'nome' => 'Cidadão Ciência',
        'email' => 'ciencia@example.com',
        'password' => Hash::make('password'),
        'role' => 'cidadao',
        'ativo' => true,
    ]);
    $servidor = Usuario::create([
        'nome' => 'Servidor Setor',
        'email' => 'serv@example.com',
        'password' => Hash::make('password'),
        'role' => 'servidor',
        'ativo' => true,
    ]);
    $setor = Setor::create([
        'setor_sigla' => 'SECAMB',
        'setor_nome' => 'Secretaria de Meio Ambiente',
        'ativo' => true,
    ]);
    $servidor->setoresSobResponsabilidade()->attach($setor->id);

    $requerimento = Requerimento::create([
        'usuario_id' => $cidadao->id,
        'setor_id' => $setor->id,
        'objetoDoRequerimento' => 'Licença Prévia (LP)',
        'status' => Requerimento::STATUS_AGUARDANDO_COMPLEMENTACAO,
        'data_devolucao' => now()->subDays(125),
    ]);

    $this->actingAs($cidadao)
        ->get(route('requerimentos.cidadao.visualizar', $requerimento->id))
        ->assertOk();

    expect($requerimento->fresh()->data_ciencia_complementacao)->not->toBeNull();

    $this->actingAs($servidor)
        ->post(route('setor.requerimentos.prorrogar', [$setor->id, $requerimento->id]), [
            'dias_adicionais' => 30,
            'motivo_prorrogacao' => 'Aguardando estudo hidrológico.',
        ])
        ->assertRedirect(route('setor.requerimentos.show', [$setor->id, $requerimento->id]));

    $requerimento->refresh();
    $requerimento->forceFill(['data_ciencia_complementacao' => now()->subDays(125)])->saveQuietly();

    $this->artisan('requerimentos:expirar')->expectsOutput('Processos arquivados: 0.');
    expect($requerimento->fresh()->status)->toBe(Requerimento::STATUS_AGUARDANDO_COMPLEMENTACAO);

    $requerimento->forceFill(['data_ciencia_complementacao' => now()->subDays(151)])->saveQuietly();
    $this->artisan('requerimentos:expirar')->expectsOutput('Processos arquivados: 1.');
    expect($requerimento->fresh()->status)->toBe(Requerimento::STATUS_ARQUIVADO_COMPLEMENTACAO);
});

test('cidadao pode protocolar recurso administrativo apos indeferimento', function () {
    Mail::fake();
    Storage::fake('local');

    $cidadao = Usuario::create([
        'nome' => 'Requerente Recurso',
        'email' => 'rec@example.com',
        'password' => Hash::make('password'),
        'role' => 'cidadao',
        'ativo' => true,
    ]);
    $servidor = Usuario::create([
        'nome' => 'Servidor Recurso',
        'email' => 'servrec@example.com',
        'password' => Hash::make('password'),
        'role' => 'servidor',
        'ativo' => true,
    ]);
    $setor = Setor::create(['setor_sigla' => 'SECAMB', 'setor_nome' => 'SECAMB', 'ativo' => true]);
    $servidor->setoresSobResponsabilidade()->attach($setor->id);

    $requerimento = Requerimento::create([
        'usuario_id' => $cidadao->id,
        'setor_id' => $setor->id,
        'objetoDoRequerimento' => 'Licença de Operação (LO)',
        'status' => Requerimento::STATUS_INDEFERIDO,
    ]);

    $this->actingAs($cidadao)
        ->get(route('requerimentos.cidadao.visualizar', $requerimento->id))
        ->assertOk()
        ->assertSee('Recurso Administrativo');

    $this->post(route('requerimentos.recurso', $requerimento->id), [
        'fundamentacao_recurso' => 'Apresento novo laudo técnico comprovando mitigação.',
        'arquivos' => [UploadedFile::fake()->createWithContent('laudo.pdf', 'Laudo')],
    ])->assertRedirect(route('requerimentos.cidadao.visualizar', $requerimento->id));

    expect($requerimento->fresh()->status)->toBe(Requerimento::STATUS_EM_RECURSO)
        ->and($requerimento->fresh()->recurso_enviado_em)->not->toBeNull();

    $this->actingAs($servidor)
        ->patch(route('setor.requerimentos.atualizarStatus', [$setor->id, $requerimento->id]), [
            'status' => Requerimento::STATUS_DEFERIDO,
            'observacao' => 'Recurso provido.',
        ])
        ->assertSessionDoesntHaveErrors();

    expect($requerimento->fresh()->status)->toBe(Requerimento::STATUS_DEFERIDO);
});

test('emissao de licenca gera numero, validade, codigo verificador, consulta publica LGPD, DOM e auditoria', function () {
    Mail::fake();
    Storage::fake('local');

    $admin = Usuario::create([
        'nome' => 'Admin Auditor',
        'email' => 'adminaudit@example.com',
        'password' => Hash::make('password'),
        'role' => 'admin',
        'ativo' => true,
    ]);
    $servidor = Usuario::create([
        'nome' => 'Servidor Licenca',
        'email' => 'servlic@example.com',
        'password' => Hash::make('password'),
        'role' => 'servidor',
        'ativo' => true,
    ]);
    $cidadao = Usuario::create([
        'nome' => 'Fulano Pessoa Fisica',
        'cpf' => '529.982.247-25',
        'email' => 'fulano@example.com',
        'password' => Hash::make('password'),
        'role' => 'cidadao',
        'ativo' => true,
    ]);
    $setor = Setor::create(['setor_sigla' => 'SECAMB', 'setor_nome' => 'SECAMB', 'ativo' => true]);
    $servidor->setoresSobResponsabilidade()->attach($setor->id);

    $empreendimentoPj = Empreendimento::create([
        'usuario_id' => $cidadao->id,
        'nome' => 'Mineradora Chapada Diamantina',
        'cnpj' => '11.222.333/0001-81',
        'bairro' => 'Centro',
        'cidade' => 'Seabra',
        'estado' => 'BA',
    ]);

    $requerimento = Requerimento::create([
        'usuario_id' => $cidadao->id,
        'empreendimento_id' => $empreendimentoPj->id,
        'setor_id' => $setor->id,
        'numero_protocolo' => '2026/555',
        'objetoDoRequerimento' => 'Licença de Operação (LO)',
        'status' => Requerimento::STATUS_DEFERIDO,
    ]);

    $this->actingAs($servidor)
        ->patch(route('setor.requerimentos.atualizarStatus', [$setor->id, $requerimento->id]), [
            'status' => Requerimento::STATUS_LICENCA_EMITIDA,
            'licenca_validade' => now()->addYears(3)->toDateString(),
            'arquivos' => [UploadedFile::fake()->createWithContent('lo.pdf', 'Licença Oficial')],
        ])
        ->assertSessionDoesntHaveErrors();

    $requerimento->refresh();
    expect($requerimento->licenca_numero)->toStartWith('LO ')
        ->and($requerimento->codigo_verificacao)->toStartWith('SECAMB-')
        ->and($requerimento->licenca_validade)->not->toBeNull();

    $this->actingAs($servidor)
        ->post(route('setor.requerimentos.dom', [$setor->id, $requerimento->id]), [
            'extrato_dom_edicao' => 'Edição 2026-099',
            'extrato_dom_publicado_em' => now()->toDateString(),
        ])
        ->assertRedirect(route('setor.requerimentos.show', [$setor->id, $requerimento->id]));

    auth()->logout();

    $this->get(route('consulta-publica.index', ['q' => '2026/555']))
        ->assertOk()
        ->assertSee('Mineradora Chapada Diamantina')
        ->assertSee($requerimento->licenca_numero)
        ->assertSee('Edição 2026-099')
        ->assertDontSee('529.982.247-25')
        ->assertDontSee('fulano@example.com');

    $this->actingAs($cidadao)
        ->get(route('admin.auditoria.index'))
        ->assertForbidden();

    $this->actingAs($admin)
        ->get(route('admin.auditoria.index'))
        ->assertOk()
        ->assertSee('Publicação no Diário Oficial registrada');

    expect(Activity::count())->toBeGreaterThan(0);
});
