<?php

use App\Mail\AlertaCidadaoMail;
use App\Models\AssuntoRequerimento;
use App\Models\Cargo;
use App\Models\ConfiguracaoSistema;
use App\Models\HistoricoRequerimento;
use App\Models\NotificacaoCidadao;
use App\Models\RegraAlerta;
use App\Models\Requerimento;
use App\Models\Setor;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

function criarCenarioBasicoSetor(): array
{
    $admin = Usuario::create([
        'tipo_registro' => 'fisica',
        'nome' => 'Admin Geral',
        'email' => 'admin.rbac@example.com',
        'password' => Hash::make('password'),
        'role' => 'admin',
        'ativo' => true,
    ]);

    $cidadao = Usuario::create([
        'tipo_registro' => 'fisica',
        'nome' => 'Carlos Cidadão',
        'cpf' => '529.982.247-25',
        'email' => 'carlos.cidadao@example.com',
        'password' => Hash::make('password'),
        'role' => 'cidadao',
        'ativo' => true,
    ]);

    $setor = Setor::create([
        'setor_nome' => 'Meio Ambiente',
        'setor_sigla' => 'SEMMA',
        'ativo' => true,
    ]);

    $assunto = AssuntoRequerimento::create([
        'setor_id' => $setor->id,
        'descricao' => 'Licença Ambiental Simplificada',
        'ativo' => true,
    ]);

    return compact('admin', 'cidadao', 'setor', 'assunto');
}

test('administrador cria cargo com permissoes, redistribui usuario e sistema bloqueia acoes nao permitidas', function () {
    Mail::fake();
    $cenario = criarCenarioBasicoSetor();

    $servidor = Usuario::create([
        'tipo_registro' => 'fisica',
        'nome' => 'Ana Triagem',
        'email' => 'ana.triagem@example.com',
        'password' => Hash::make('password'),
        'role' => 'servidor',
        'ativo' => true,
    ]);
    $cenario['setor']->responsaveis()->attach($servidor->id);

    $this->actingAs($cenario['admin'])
        ->post(route('admin.cargos.store'), [
            'nome' => 'Triador Ambiental',
            'descricao' => 'Apenas triagem e pedido de documentos',
            'permissoes' => ['processo.triar', 'processo.prorrogar'],
            'ativo' => 1,
        ])
        ->assertRedirect(route('admin.cargos.index'));

    $cargo = Cargo::where('nome', 'Triador Ambiental')->firstOrFail();
    expect($cargo->permissoes)->toBe(['processo.triar', 'processo.prorrogar']);

    $this->actingAs($cenario['admin'])
        ->put(route('admin.users.update', $servidor->id), [
            'nome' => $servidor->nome,
            'email' => $servidor->email,
            'role' => 'servidor',
            'cargo_id' => $cargo->id,
            'setores' => [$cenario['setor']->id],
            'ativo' => 1,
        ])
        ->assertRedirect(route('admin.users.index'));

    $servidor->refresh();
    expect($servidor->cargo_id)->toBe($cargo->id);

    $requerimento = Requerimento::create([
        'usuario_id' => $cenario['cidadao']->id,
        'setor_id' => $cenario['setor']->id,
        'assunto_id' => $cenario['assunto']->id,
        'status' => Requerimento::STATUS_PROTOCOLADO,
        'motivo' => 'Solicitação inicial',
    ]);

    // Pode triar (mover para Em análise)
    $this->actingAs($servidor)
        ->patch(route('setor.requerimentos.atualizarStatus', [$cenario['setor']->id, $requerimento->id]), [
            'status' => Requerimento::STATUS_EM_ANALISE,
            'observacao' => 'Triagem iniciada',
        ])
        ->assertRedirect();

    expect($requerimento->fresh()->status)->toBe(Requerimento::STATUS_EM_ANALISE);

    // Move manualmente para Análise concluída para tentar deferir sem permissão
    $requerimento->update(['status' => Requerimento::STATUS_ANALISE_CONCLUIDA]);

    $this->actingAs($servidor)
        ->patch(route('setor.requerimentos.atualizarStatus', [$cenario['setor']->id, $requerimento->id]), [
            'status' => Requerimento::STATUS_DEFERIDO,
            'observacao' => 'Tentativa sem alçada',
        ])
        ->assertForbidden();
});

test('modo hierarquico impede autohomologacao pelo tecnico responsavel e permite redistribuicao', function () {
    Mail::fake();
    $cenario = criarCenarioBasicoSetor();

    $cargoDecisor = Cargo::create([
        'nome' => 'Analista e Decisor',
        'slug' => 'analista-e-decisor',
        'permissoes' => ['processo.triar', 'processo.analisar', 'processo.decidir', 'processo.distribuir'],
        'ativo' => true,
    ]);

    $analista = Usuario::create([
        'tipo_registro' => 'fisica',
        'nome' => 'Bruno Analista',
        'email' => 'bruno.analista@example.com',
        'password' => Hash::make('password'),
        'role' => 'servidor',
        'cargo_id' => $cargoDecisor->id,
        'ativo' => true,
    ]);
    $secretario = Usuario::create([
        'tipo_registro' => 'fisica',
        'nome' => 'Helena Secretária',
        'email' => 'helena.sec@example.com',
        'password' => Hash::make('password'),
        'role' => 'servidor',
        'cargo_id' => $cargoDecisor->id,
        'ativo' => true,
    ]);
    $cenario['setor']->responsaveis()->attach([$analista->id, $secretario->id]);

    $this->actingAs($cenario['admin'])
        ->put(route('admin.prazos.update'), [
            'modo_operacao' => ConfiguracaoSistema::MODO_HIERARQUICO,
            'bloquear_autohomologacao' => 1,
            'prazo_padrao_complementacao_dias' => 30,
        ])
        ->assertRedirect(route('admin.prazos.index'));

    $requerimento = Requerimento::create([
        'usuario_id' => $cenario['cidadao']->id,
        'setor_id' => $cenario['setor']->id,
        'assunto_id' => $cenario['assunto']->id,
        'status' => Requerimento::STATUS_ANALISE_CONCLUIDA,
        'tecnico_responsavel_id' => $analista->id,
    ]);

    // Mesmo tendo permissao processo.decidir, Bruno foi o técnico responsável da análise -> 403
    $this->actingAs($analista)
        ->patch(route('setor.requerimentos.atualizarStatus', [$cenario['setor']->id, $requerimento->id]), [
            'status' => Requerimento::STATUS_DEFERIDO,
            'observacao' => 'Autohomologação',
        ])
        ->assertForbidden();

    // Helena (outro servidor com permissão) consegue deferir normalmente
    $this->actingAs($secretario)
        ->patch(route('setor.requerimentos.atualizarStatus', [$cenario['setor']->id, $requerimento->id]), [
            'status' => Requerimento::STATUS_DEFERIDO,
            'observacao' => 'Deferido pela autoridade superior',
        ])
        ->assertRedirect();

    expect($requerimento->fresh()->status)->toBe(Requerimento::STATUS_DEFERIDO);

    // Redistribuição de técnico responsável
    $this->actingAs($secretario)
        ->post(route('setor.requerimentos.atribuirTecnico', [$cenario['setor']->id, $requerimento->id]), [
            'tecnico_responsavel_id' => $secretario->id,
        ])
        ->assertRedirect();

    expect($requerimento->fresh()->tecnico_responsavel_id)->toBe($secretario->id);
});

test('prazo especifico por documento solicitado pode ser definido e editado e controla expiracao', function () {
    Mail::fake();
    $cenario = criarCenarioBasicoSetor();

    $tecnico = Usuario::create([
        'tipo_registro' => 'fisica',
        'nome' => 'Marcos Técnico',
        'email' => 'marcos.tec@example.com',
        'password' => Hash::make('password'),
        'role' => 'servidor',
        'ativo' => true,
    ]);
    $cenario['setor']->responsaveis()->attach($tecnico->id);

    $requerimento = Requerimento::create([
        'usuario_id' => $cenario['cidadao']->id,
        'setor_id' => $cenario['setor']->id,
        'assunto_id' => $cenario['assunto']->id,
        'status' => Requerimento::STATUS_EM_ANALISE,
    ]);

    // Solicita documento com prazo específico de 15 dias
    $this->actingAs($tecnico)
        ->patch(route('setor.requerimentos.atualizarStatus', [$cenario['setor']->id, $requerimento->id]), [
            'status' => Requerimento::STATUS_AGUARDANDO_COMPLEMENTACAO,
            'observacao' => 'Apresentar PGRS atualizado',
            'nome_documento_solicitado' => 'PGRS Assinado',
            'prazo_dias' => 15,
        ])
        ->assertRedirect();

    $historico = HistoricoRequerimento::where('requerimento_id', $requerimento->id)
        ->where('solicita_novo_documento', true)
        ->firstOrFail();

    expect($historico->prazo_dias)->toBe(15)
        ->and($historico->prazo_limite)->not->toBeNull()
        ->and($requerimento->fresh()->prazo_complementacao_limite)->not->toBeNull();

    // Edita somente o prazo desse documento solicitado para 45 dias
    $this->actingAs($tecnico)
        ->patch(route('setor.requerimentos.documento-prazo', [$cenario['setor']->id, $requerimento->id, $historico->id]), [
            'prazo_dias' => 45,
            'motivo' => 'Estudo complexo exige mais tempo',
        ])
        ->assertRedirect();

    $historico->refresh();
    $requerimento->refresh();

    expect($historico->prazo_dias)->toBe(45)
        ->and($requerimento->prazo_complementacao_limite->format('Y-m-d'))
        ->toBe($historico->prazo_limite->format('Y-m-d'));

    // Quando o prazo específico vence, o arquivamento automático respeita essa data
    $requerimento->update(['prazo_complementacao_limite' => now()->subDay()]);
    expect($requerimento->arquivarSeComplementacaoVencida())->toBeTrue()
        ->and($requerimento->fresh()->status)->toBe(Requerimento::STATUS_ARQUIVADO_COMPLEMENTACAO);
});

test('alertas configuraveis disparam notificacao e email sem duplicar e cidadao marca como lido', function () {
    Mail::fake();
    $cenario = criarCenarioBasicoSetor();
    RegraAlerta::query()->update(['ativo' => false]);

    $servidor = Usuario::create([
        'tipo_registro' => 'fisica',
        'nome' => 'Clara Servidora',
        'email' => 'clara.srv@example.com',
        'password' => Hash::make('password'),
        'role' => 'servidor',
        'ativo' => true,
    ]);
    $cenario['setor']->responsaveis()->attach($servidor->id);

    $this->actingAs($cenario['admin'])
        ->post(route('admin.alertas.store'), [
            'nome' => 'Aviso 5 dias antes do vencimento',
            'gatilho' => 'complementacao_vencendo',
            'dias_antecedencia' => 5,
            'severidade' => 'urgente',
            'titulo_template' => 'Prazo próximo: {{protocolo}}',
            'mensagem_template' => 'Olá {{cidadao}}, restam {{dias_restantes}} dia(s) até {{prazo_data}}.',
            'enviar_email' => 1,
            'notificacao_interna' => 1,
            'ativo' => 1,
        ])
        ->assertRedirect(route('admin.alertas.index'));

    $requerimento = Requerimento::create([
        'usuario_id' => $cenario['cidadao']->id,
        'setor_id' => $cenario['setor']->id,
        'assunto_id' => $cenario['assunto']->id,
        'numero_protocolo' => '2026/0099',
        'status' => Requerimento::STATUS_AGUARDANDO_COMPLEMENTACAO,
        'prazo_complementacao_limite' => now()->addDays(3),
    ]);

    $this->artisan('alertas:disparar')->assertExitCode(0);
    $this->artisan('alertas:disparar')->assertExitCode(0);

    $notificacoes = NotificacaoCidadao::where('usuario_id', $cenario['cidadao']->id)->get();
    expect($notificacoes)->toHaveCount(1)
        ->and($notificacoes->first()->titulo)->toContain('2026/0099');

    Mail::assertSent(AlertaCidadaoMail::class, 1);

    // Cidadão visualiza central de alertas e marca como lido
    $this->actingAs($cenario['cidadao'])
        ->get(route('cidadao.alertas.index'))
        ->assertOk()
        ->assertSee('2026/0099');

    $this->actingAs($cenario['cidadao'])
        ->post(route('cidadao.alertas.ler', $notificacoes->first()->id))
        ->assertRedirect();

    expect($notificacoes->first()->fresh()->lida_em)->not->toBeNull();

    // Servidor envia alerta manual direto do painel do setor
    $this->actingAs($servidor)
        ->post(route('setor.requerimentos.alertarCidadao', [$cenario['setor']->id, $requerimento->id]), [
            'titulo' => 'Comparecer para vistoria',
            'mensagem' => 'A equipe estará no local amanhã às 9h.',
            'severidade' => 'aviso',
            'enviar_email' => 1,
        ])
        ->assertRedirect();

    expect(NotificacaoCidadao::where('usuario_id', $cenario['cidadao']->id)->count())->toBe(2);
    Mail::assertSent(AlertaCidadaoMail::class, 2);
});

test('administrador pode excluir cargo sem usuarios vinculados e fica impedido quando em uso', function () {
    $cenario = criarCenarioBasicoSetor();

    $cargo = Cargo::create([
        'nome' => 'Cargo Temporário',
        'slug' => 'cargo-temporario',
        'permissoes' => ['processo.triar'],
        'ativo' => true,
    ]);

    $servidor = Usuario::create([
        'tipo_registro' => 'fisica',
        'nome' => 'Servidor Vinculado',
        'email' => 'vinculado@example.com',
        'password' => Hash::make('password'),
        'role' => 'servidor',
        'cargo_id' => $cargo->id,
        'ativo' => true,
    ]);

    $this->actingAs($cenario['admin'])
        ->delete(route('admin.cargos.destroy', $cargo))
        ->assertSessionHasErrors('cargo');

    expect(Cargo::find($cargo->id))->not->toBeNull();

    $servidor->update(['cargo_id' => null]);

    $this->actingAs($cenario['admin'])
        ->delete(route('admin.cargos.destroy', $cargo))
        ->assertRedirect(route('admin.cargos.index'));

    expect(Cargo::find($cargo->id))->toBeNull();
});

test('cargo com permissao sistema.admin concede acesso total administrativo ao servidor', function () {
    $cenario = criarCenarioBasicoSetor();

    $cargoAdmin = Cargo::create([
        'nome' => 'Administrador Geral',
        'slug' => 'administrador-geral',
        'permissoes' => ['sistema.admin'],
        'ativo' => true,
    ]);

    $servidorAdmin = Usuario::create([
        'tipo_registro' => 'fisica',
        'nome' => 'Servidor Admin',
        'email' => 'srv.admin@example.com',
        'password' => Hash::make('password'),
        'role' => 'servidor',
        'cargo_id' => $cargoAdmin->id,
        'ativo' => true,
    ]);

    expect($servidorAdmin->isAdmin())->toBeTrue()
        ->and($servidorAdmin->temPermissao('processo.decidir'))->toBeTrue()
        ->and($servidorAdmin->temPermissao('cargos.gerenciar'))->toBeTrue();

    $this->actingAs($servidorAdmin)->get(route('admin.modelos.index'))->assertOk();
    $this->actingAs($servidorAdmin)->get(route('admin.setores.index'))->assertOk();
    $this->actingAs($servidorAdmin)->get(route('admin.cargos.index'))->assertOk();
    $this->actingAs($servidorAdmin)->get(route('admin.prazos.index'))->assertOk();
    $this->actingAs($servidorAdmin)->get(route('admin.users.index'))->assertOk();
    $this->actingAs($servidorAdmin)->get(route('admin.auditoria.index'))->assertOk();
});

test('administrador pode excluir regra de alerta e desativar ou reativar usuario', function () {
    $cenario = criarCenarioBasicoSetor();

    $regra = RegraAlerta::create([
        'nome' => 'Regra para Excluir',
        'gatilho' => 'complementacao_solicitada',
        'severidade' => 'info',
        'titulo_template' => 'Título',
        'mensagem_template' => 'Mensagem',
        'ativo' => true,
    ]);

    $this->actingAs($cenario['admin'])
        ->delete(route('admin.alertas.destroy', $regra))
        ->assertRedirect(route('admin.alertas.index'));

    expect(RegraAlerta::find($regra->id))->toBeNull();

    $servidor = Usuario::create([
        'tipo_registro' => 'fisica',
        'nome' => 'Servidor Desativável',
        'email' => 'desativavel@example.com',
        'password' => Hash::make('password123'),
        'role' => 'servidor',
        'ativo' => true,
    ]);

    $this->actingAs($cenario['admin'])
        ->patch(route('admin.users.toggle-ativo', $servidor))
        ->assertRedirect(route('admin.users.index'));

    expect($servidor->fresh()->ativo)->toBeFalse();

    // Usuário desativado não consegue fazer login
    auth()->logout();
    $this->post('/login', [
        'email' => $servidor->email,
        'password' => 'password123',
    ])->assertSessionHasErrors('email');

    // Reativando
    $this->actingAs($cenario['admin'])
        ->patch(route('admin.users.toggle-ativo', $servidor))
        ->assertRedirect(route('admin.users.index'));

    expect($servidor->fresh()->ativo)->toBeTrue();
});

test('regra de alerta por mudanca de status filtra status especificos, renderiza mensagem customizada e inclui link da acao', function () {
    Mail::fake();
    $cenario = criarCenarioBasicoSetor();

    $servidor = Usuario::create([
        'tipo_registro' => 'fisica',
        'nome' => 'Analista Status',
        'email' => 'analista.status@example.com',
        'password' => Hash::make('password'),
        'role' => 'servidor',
        'ativo' => true,
    ]);
    $cenario['setor']->responsaveis()->attach($servidor->id);

    $this->actingAs($cenario['admin'])
        ->post(route('admin.alertas.store'), [
            'nome' => 'Notificar apenas Deferimento',
            'gatilho' => 'status_alterado',
            'status_alvo' => [Requerimento::STATUS_DEFERIDO],
            'severidade' => 'info',
            'titulo_template' => 'Processo {protocolo} atualizado para {status}',
            'mensagem_template' => 'Despacho: {observacao}',
            'enviar_email' => 1,
            'notificacao_interna' => 1,
            'ativo' => 1,
        ])
        ->assertRedirect(route('admin.alertas.index'));

    $requerimento = Requerimento::create([
        'usuario_id' => $cenario['cidadao']->id,
        'setor_id' => $cenario['setor']->id,
        'assunto_id' => $cenario['assunto']->id,
        'numero_protocolo' => '2026/0555',
        'status' => Requerimento::STATUS_PROTOCOLADO,
    ]);

    // Mudar para Em análise NÃO deve disparar a regra configurada para Deferido
    $this->actingAs($servidor)
        ->patch(route('setor.requerimentos.atualizarStatus', [$cenario['setor']->id, $requerimento->id]), [
            'status' => Requerimento::STATUS_EM_ANALISE,
            'observacao' => 'Iniciando análise',
        ])
        ->assertRedirect();

    expect(NotificacaoCidadao::where('usuario_id', $cenario['cidadao']->id)->count())->toBe(0);
    Mail::assertNothingSent();

    // Avança para Análise concluída e depois para Deferido -> DEVE disparar com mensagem e link
    $requerimento->update(['status' => Requerimento::STATUS_ANALISE_CONCLUIDA]);

    $this->actingAs($servidor)
        ->patch(route('setor.requerimentos.atualizarStatus', [$cenario['setor']->id, $requerimento->id]), [
            'status' => Requerimento::STATUS_DEFERIDO,
            'observacao' => 'Licença aprovada conforme parecer técnico.',
        ])
        ->assertRedirect();

    $notificacao = NotificacaoCidadao::where('usuario_id', $cenario['cidadao']->id)->firstOrFail();
    $linkEsperado = route('requerimentos.cidadao.visualizar', $requerimento->id);

    expect($notificacao->titulo)->toBe('Processo 2026/0555 atualizado para Deferido')
        ->and($notificacao->mensagem)->toBe('Despacho: Licença aprovada conforme parecer técnico.')
        ->and($notificacao->url)->toBe($linkEsperado);

    Mail::assertSent(AlertaCidadaoMail::class, 1);

    $this->actingAs($cenario['cidadao'])
        ->get(route('cidadao.alertas.index'))
        ->assertOk()
        ->assertSee($linkEsperado)
        ->assertSee('Acessar ação');
});

test('seeder cria regras de alerta para todos os status do sistema sem duplicar', function () {
    $this->seed(\Database\Seeders\RegrasAlertasStatusSeeder::class);
    $this->seed(\Database\Seeders\RegrasAlertasStatusSeeder::class);

    $regrasStatus = RegraAlerta::where('gatilho', 'status_alterado')->get();

    expect($regrasStatus)->toHaveCount(count(Requerimento::STATUS_DISPONIVEIS));

    foreach (Requerimento::STATUS_DISPONIVEIS as $status) {
        expect($regrasStatus->contains(fn ($r) => $r->status_alvo === [$status]))->toBeTrue();
    }
});

test('administrador pode visualizar formulario do setor como usuario comum sem envio', function () {
    $cenario = criarCenarioBasicoSetor();

    $this->actingAs($cenario['admin'])
        ->get(route('admin.setores.visualizar-formulario', $cenario['setor']->id))
        ->assertOk()
        ->assertSee('Modo de visualização administrativa')
        ->assertSee('data-preview-admin="true"', false)
        ->assertSee('Envio desabilitado (visualização)');
});

test('usuario autenticado nao acessa tela de login', function () {
    $cenario = criarCenarioBasicoSetor();

    $this->actingAs($cenario['cidadao'])
        ->get(route('login'))
        ->assertRedirect();
});
