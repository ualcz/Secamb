<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('requerimentos', function (Blueprint $table) {
            $table->foreignId('requerimento_origem_id')
                ->nullable()
                ->after('empreendimento_id')
                ->constrained('requerimentos')
                ->nullOnDelete();

            $table->timestamp('data_ciencia_complementacao')->nullable()->after('data_devolucao');
            $table->unsignedInteger('prazo_prorrogado_dias')->default(0)->after('data_ciencia_complementacao');
            $table->text('motivo_prorrogacao')->nullable()->after('prazo_prorrogado_dias');

            $table->timestamp('data_ciencia_indeferimento')->nullable()->after('motivo_prorrogacao');
            $table->timestamp('prazo_recurso_ate')->nullable()->after('data_ciencia_indeferimento');
            $table->timestamp('recurso_enviado_em')->nullable()->after('prazo_recurso_ate');

            $table->string('licenca_numero', 60)->nullable()->unique()->after('recurso_enviado_em');
            $table->timestamp('licenca_emitida_em')->nullable()->after('licenca_numero');
            $table->date('licenca_validade')->nullable()->after('licenca_emitida_em');

            $table->string('codigo_verificacao', 40)->nullable()->unique()->after('licenca_validade');
            $table->date('extrato_dom_publicado_em')->nullable()->after('codigo_verificacao');
            $table->string('extrato_dom_edicao', 80)->nullable()->after('extrato_dom_publicado_em');
        });
    }

    public function down(): void
    {
        Schema::table('requerimentos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('requerimento_origem_id');
            $table->dropColumn([
                'data_ciencia_complementacao',
                'prazo_prorrogado_dias',
                'motivo_prorrogacao',
                'data_ciencia_indeferimento',
                'prazo_recurso_ate',
                'recurso_enviado_em',
                'licenca_numero',
                'licenca_emitida_em',
                'licenca_validade',
                'codigo_verificacao',
                'extrato_dom_publicado_em',
                'extrato_dom_edicao',
            ]);
        });
    }
};
