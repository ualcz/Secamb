<?php

namespace App\Http\Controllers;

use App\Models\Usuario;
use App\Models\Requerimento;
use App\Models\Setor;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPDF;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class RequerimentoPdfController extends Controller
{
    /**
     * Transforma a view Blade em um documento PDF (instância do DomPDF).
     */
    public static function criarPdf(
        Usuario $nomeRequerente,
        string $setorNome,
        ?string $setorChave = null,
        ?string $objeto = null,
        ?string $descricao = null,
        ?string $mensagem = null,
        ?string $numeroProtocolo = null,
        ?Requerimento $requerimento = null,
        bool $declaracaoAceita = false,
        ?\DateTimeInterface $dataAceite = null
    ): DomPDF {
        return Pdf::loadView('pdf.requerimento', [
            'aluno' => $nomeRequerente,
            'nomeRequerente' => $nomeRequerente,
            'requerimento' => $requerimento,
            'setorNome' => $setorNome,
            'setorChave' => $setorChave,
            'objeto' => $objeto,
            'descricao' => $descricao,
            'mensagem' => $mensagem,
            'numeroProtocolo' => $numeroProtocolo,
            'declaracaoAceita' => $declaracaoAceita,
            'dataAceite' => $dataAceite,
        ])->setPaper('a4', 'portrait');
    }

    public static function criarComprovante(
        Usuario $nomeRequerente,
        string $setor,
        ?string $objeto = null,
        ?string $descricao = null,
        string $numeroProtocolo = '',
        ?\Carbon\Carbon $dataSolicitacao = null,
        ?string $codigoVerificacao = null,
        ?string $licencaNumero = null,
    ): DomPDF {
        return Pdf::loadView('pdf.comprovante', [
            'nomeRequerente' => $nomeRequerente,
            'objeto' => $objeto,
            'descricao' => $descricao,
            'setor' => $setor,
            'numeroProtocolo' => $numeroProtocolo,
            'dataSolicitacao' => $dataSolicitacao,
            'codigoVerificacao' => $codigoVerificacao,
            'licencaNumero' => $licencaNumero,
        ])->setPaper('a4', 'portrait');
    }

    /**
     * Rota para visualizar diretamente a Blade (HTML) no navegador.
     */
    public function visualizarBlade(Request $request)
    {
        $dados = $this->resolverDados($request);

        return view('pdf.requerimento', $dados);
    }

    /**
     * Rota para transformar a Blade em PDF e exibir (stream) ou baixar no navegador.
     */
    public function gerarPdf(Request $request)
    {
        $dados = $this->resolverDados($request);

        $pdf = self::criarPdf(
            nomeRequerente: $dados['aluno'],
            setorNome: $dados['setorNome'],
            setorChave: $dados['setorChave'],
            objeto: $dados['objeto'],
            descricao: $dados['descricao'],
            mensagem: $dados['mensagem'],
            numeroProtocolo: $dados['numeroProtocolo'],
            requerimento: $dados['requerimento']
        );

        $nomeArquivo = 'Requerimento_' . Str::slug($dados['aluno']->nome) . '_' . date('Ymd_His') . '.pdf';

        if ($request->query('download') == '1') {
            return $pdf->download($nomeArquivo);
        }

        return $pdf->stream($nomeArquivo);
    }

    public function gerarComprovante($id, Request $request)
    {
        $requerimento = Requerimento::with('usuario', 'setor')
            ->where('id', $id)
            ->firstOrFail();

        $usuario = $request->user();
        if (
            !$usuario->isAdmin()
            && !$usuario->isServidor()
            && !$usuario->ehResponsavelDoSetor($requerimento->setor_id)
            && !$usuario->podeAcompanharRequerimento($requerimento)
        ) {
            abort(403, 'Acesso não autorizado.');
        }

        $tipoProcesso = $requerimento->tipo_processo_formatado;
        $protocolo = $requerimento->numero_protocolo
            ?: (($requerimento->created_at?->format('Y') ?? date('Y')) . '/' . $requerimento->id);
        $codigoVerificacao = $requerimento->garantirCodigoVerificacao();

        $pdf = self::criarComprovante(
            nomeRequerente: $requerimento->usuario,
            setor: $requerimento->setor?->setor_sigla ?? $requerimento->setor_sigla,
            objeto: $tipoProcesso,
            descricao: $requerimento->descricao ?? $requerimento->motivo,
            numeroProtocolo: $protocolo,
            dataSolicitacao: $requerimento->created_at,
            codigoVerificacao: $codigoVerificacao,
            licencaNumero: $requerimento->licenca_numero,
        );

        $nomeArquivo = 'Comprovante_' . Str::slug($requerimento->usuario->nome) . '_' . date('Ymd_His') . '.pdf';

        if ($request->query('download') == '1') {
            return $pdf->download($nomeArquivo);
        }

        return $pdf->stream($nomeArquivo);
    }

    /**
     * Resolve os dados do solicitante e parâmetros do formulário a partir da requisição ou dados autenticados.
     */
    private function resolverDados(Request $request): array
    {
        $aluno = auth()->user()?->loadMissing('endereco');
        $requerimento = null;

        // 2. Modelo e setor
        $setorParam = $request->query('setor', $request->query('modelo'));
        $modelos = Setor::obterSetoresFormatados();

        $modeloAtivo = null;
        if ($setorParam) {
            if (isset($modelos[$setorParam])) {
                $modeloAtivo = $modelos[$setorParam];
            } else {
                foreach ($modelos as $mod) {
                    if (strcasecmp($mod['setor_sigla'] ?? '', $setorParam) === 0) {
                        $modeloAtivo = $mod;
                        break;
                    }
                }
            }
        }
        $modeloAtivo = $modeloAtivo ?: (reset($modelos) ?: []);
        $setorNome = $modeloAtivo['setor_nome'] ?? 'Setor Responsável';

        // 3. Objeto e Mensagem
        $objeto = $request->query('objeto', 'Licenciamento Ambiental');
        $mensagem = $request->query('mensagem', 'Solicitação de requerimento ambiental para análise do setor competente.');

        return [
            'aluno' => $aluno,
            'requerimento' => $requerimento,
            'descricao' => $requerimento?->descricao ?? $request->query('descricao'),
            'setorNome' => $setorNome,
            'setorChave' => (string) ($modeloAtivo['id'] ?? $setorParam),
            'objeto' => $objeto,
            'mensagem' => $mensagem,
            'numeroProtocolo' => $request->query('numero_protocolo'),
            'declaracaoAceita' => false,
            'dataAceite' => null,
        ];
    }

}
