<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cargos', function (Blueprint $table) {
            $table->id();
            $table->string('nome', 120);
            $table->string('slug', 120)->unique();
            $table->string('descricao', 500)->nullable();
            $table->json('permissoes');
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });

        Schema::table('usuarios', function (Blueprint $table) {
            $table->foreignId('cargo_id')
                ->nullable()
                ->after('role')
                ->constrained('cargos')
                ->nullOnDelete();
        });

        Schema::create('configuracoes_sistema', function (Blueprint $table) {
            $table->id();
            $table->string('modo_operacao', 30)->default('enxuto'); // 'enxuto' | 'hierarquico'
            $table->boolean('bloquear_autohomologacao')->default(false);
            $table->unsignedInteger('prazo_padrao_complementacao_dias')->default(120);
            $table->string('nome_prefeitura', 180)->default('Prefeitura Municipal de Seabra');
            $table->string('sigla_orgao', 40)->default('SECAMB');
            $table->timestamps();
        });

        Schema::create('regras_alertas', function (Blueprint $table) {
            $table->id();
            $table->string('nome', 150);
            $table->string('gatilho', 60)->index();
            $table->unsignedInteger('dias_antecedencia')->nullable();
            $table->string('severidade', 20)->default('aviso'); // 'info' | 'aviso' | 'urgente'
            $table->string('titulo_template', 255);
            $table->text('mensagem_template');
            $table->boolean('enviar_email')->default(true);
            $table->boolean('notificacao_interna')->default(true);
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });

        Schema::create('notificacoes_cidadao', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->constrained('usuarios')->cascadeOnDelete();
            $table->foreignId('requerimento_id')->nullable()->constrained('requerimentos')->cascadeOnDelete();
            $table->foreignId('regra_alerta_id')->nullable()->constrained('regras_alertas')->nullOnDelete();
            $table->string('chave_deduplicacao', 150)->nullable()->unique();
            $table->string('severidade', 20)->default('info');
            $table->string('titulo', 255);
            $table->text('mensagem');
            $table->string('url', 500)->nullable();
            $table->timestamp('lida_em')->nullable();
            $table->timestamps();
        });

        Schema::table('historico_requerimentos', function (Blueprint $table) {
            $table->unsignedInteger('prazo_dias')->nullable()->after('nome_documento_solicitado');
            $table->timestamp('prazo_limite')->nullable()->after('prazo_dias');
        });

        Schema::table('requerimentos', function (Blueprint $table) {
            $table->timestamp('prazo_complementacao_limite')->nullable()->after('prazo_prorrogado_dias');
        });

        $agora = now();

        DB::table('configuracoes_sistema')->insert([
            'modo_operacao' => 'enxuto',
            'bloquear_autohomologacao' => false,
            'prazo_padrao_complementacao_dias' => 120,
            'nome_prefeitura' => 'Prefeitura Municipal de Seabra',
            'sigla_orgao' => 'SECAMB',
            'created_at' => $agora,
            'updated_at' => $agora,
        ]);

        DB::table('cargos')->insert([
            [
                'nome' => 'Técnico Multifunção (Prefeitura Enxuta)',
                'slug' => 'tecnico-multifuncao',
                'descricao' => 'Indicado para secretarias com 1 ou 2 técnicos: executa triagem, análise técnica, vistoria, decisão e emissão de licença.',
                'permissoes' => json_encode([
                    'processo.triar',
                    'processo.distribuir',
                    'processo.analisar',
                    'processo.vistoriar',
                    'processo.prorrogar',
                    'processo.encaminhar',
                    'processo.decidir',
                    'licenca.emitir',
                    'dom.publicar',
                    'alerta.enviar',
                ]),
                'ativo' => true,
                'created_at' => $agora,
                'updated_at' => $agora,
            ],
            [
                'nome' => 'Protocolo e Triagem',
                'slug' => 'protocolo-triagem',
                'descricao' => 'Recebe requerimentos protocolados, confere documentação inicial, solicita complementações e distribui aos analistas.',
                'permissoes' => json_encode([
                    'processo.triar',
                    'processo.distribuir',
                    'processo.encaminhar',
                    'alerta.enviar',
                ]),
                'ativo' => true,
                'created_at' => $agora,
                'updated_at' => $agora,
            ],
            [
                'nome' => 'Analista / Fiscal Ambiental',
                'slug' => 'analista-fiscal',
                'descricao' => 'Realiza análise técnica, vistorias em campo, pareceres e pedidos de documentos, sem homologação final.',
                'permissoes' => json_encode([
                    'processo.triar',
                    'processo.analisar',
                    'processo.vistoriar',
                    'processo.prorrogar',
                    'processo.encaminhar',
                    'alerta.enviar',
                ]),
                'ativo' => true,
                'created_at' => $agora,
                'updated_at' => $agora,
            ],
            [
                'nome' => 'Coordenador / Secretário Municipal',
                'slug' => 'coordenador-secretario',
                'descricao' => 'Decide processos (deferir/indeferir), redistribui cargas, emite licenças, publica no DOM e gerencia o setor.',
                'permissoes' => json_encode([
                    'processo.triar',
                    'processo.distribuir',
                    'processo.analisar',
                    'processo.vistoriar',
                    'processo.prorrogar',
                    'processo.encaminhar',
                    'processo.decidir',
                    'licenca.emitir',
                    'dom.publicar',
                    'alerta.enviar',
                    'setor.configurar',
                ]),
                'ativo' => true,
                'created_at' => $agora,
                'updated_at' => $agora,
            ],
        ]);

        DB::table('regras_alertas')->insert([
            [
                'nome' => 'Solicitação de Documento / Complementação',
                'gatilho' => 'complementacao_solicitada',
                'dias_antecedencia' => null,
                'severidade' => 'aviso',
                'titulo_template' => 'Documento solicitado no protocolo #{protocolo}',
                'mensagem_template' => 'O setor solicitou o documento "{documento}" para o processo #{protocolo} ({objeto}). Prazo até {prazo_final}.',
                'enviar_email' => false,
                'notificacao_interna' => true,
                'ativo' => true,
                'created_at' => $agora,
                'updated_at' => $agora,
            ],
            [
                'nome' => 'Prazo de Documento Editado',
                'gatilho' => 'prazo_editado',
                'dias_antecedencia' => null,
                'severidade' => 'info',
                'titulo_template' => 'Prazo atualizado no protocolo #{protocolo}',
                'mensagem_template' => 'O prazo do documento "{documento}" no processo #{protocolo} foi atualizado para {prazo_final}.',
                'enviar_email' => true,
                'notificacao_interna' => true,
                'ativo' => true,
                'created_at' => $agora,
                'updated_at' => $agora,
            ],
            [
                'nome' => 'Alerta de Vencimento de Complementação (15 dias)',
                'gatilho' => 'complementacao_vencendo',
                'dias_antecedencia' => 15,
                'severidade' => 'urgente',
                'titulo_template' => 'Atenção: faltam {dias_restantes} dia(s) para envio de documento (#{protocolo})',
                'mensagem_template' => 'Seu processo #{protocolo} ({objeto}) aguarda o documento "{documento}". Envie até {prazo_final} para evitar arquivamento.',
                'enviar_email' => true,
                'notificacao_interna' => true,
                'ativo' => true,
                'created_at' => $agora,
                'updated_at' => $agora,
            ],
            [
                'nome' => 'Alerta de Renovação de Licença (120 dias)',
                'gatilho' => 'licenca_vencendo',
                'dias_antecedencia' => 120,
                'severidade' => 'aviso',
                'titulo_template' => 'Licença {licenca} próxima do vencimento',
                'mensagem_template' => 'A licença {licenca} (protocolo #{protocolo}) vence em {prazo_final} ({dias_restantes} dia(s)). Solicite a renovação com antecedência.',
                'enviar_email' => true,
                'notificacao_interna' => true,
                'ativo' => true,
                'created_at' => $agora,
                'updated_at' => $agora,
            ],
        ]);
    }

    public function down(): void
    {
        Schema::table('requerimentos', function (Blueprint $table) {
            $table->dropColumn('prazo_complementacao_limite');
        });

        Schema::table('historico_requerimentos', function (Blueprint $table) {
            $table->dropColumn(['prazo_dias', 'prazo_limite']);
        });

        Schema::dropIfExists('notificacoes_cidadao');
        Schema::dropIfExists('regras_alertas');
        Schema::dropIfExists('configuracoes_sistema');

        Schema::table('usuarios', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cargo_id');
        });

        Schema::dropIfExists('cargos');
    }
};
