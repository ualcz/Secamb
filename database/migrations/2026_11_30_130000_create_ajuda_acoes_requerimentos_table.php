<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ajuda_acoes_requerimentos', function (Blueprint $table) {
            $table->id();
            $table->string('chave')->unique();
            $table->string('titulo');
            $table->text('descricao');
            $table->timestamps();
        });

        $agora = now();
        DB::table('ajuda_acoes_requerimentos')->insert([
            [
                'chave' => 'responder-encaminhamento',
                'titulo' => 'Responder encaminhamento',
                'descricao' => 'Registra a manifestação do setor de destino e devolve o processo ao setor que solicitou o despacho. O status do processo é mantido.',
                'created_at' => $agora,
                'updated_at' => $agora,
            ],
            [
                'chave' => 'atender',
                'titulo' => 'Atender requerimento',
                'descricao' => 'Atualiza o status para a próxima etapa permitida. Conforme o status escolhido, permite registrar justificativa, solicitar documentos complementares e anexar documentos ou pareceres. A alteração fica no histórico e pode notificar o solicitante.',
                'created_at' => $agora,
                'updated_at' => $agora,
            ],
            [
                'chave' => 'anexar-documento',
                'titulo' => 'Anexar documento',
                'descricao' => 'Junta documentos ou manifestações ao histórico do processo sem alterar o status atual.',
                'created_at' => $agora,
                'updated_at' => $agora,
            ],
            [
                'chave' => 'encaminhar',
                'titulo' => 'Encaminhar',
                'descricao' => 'Transfere a responsabilidade do processo para outro setor ou solicita um despacho/parecer. Permite indicar o serviço e as orientações para continuidade; o processo segue em análise no setor de destino.',
                'created_at' => $agora,
                'updated_at' => $agora,
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('ajuda_acoes_requerimentos');
    }
};
