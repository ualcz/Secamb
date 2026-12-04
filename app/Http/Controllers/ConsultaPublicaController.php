<?php

namespace App\Http\Controllers;

use App\Models\Requerimento;
use App\Support\DocumentoHelper;
use Illuminate\Http\Request;

class ConsultaPublicaController extends Controller
{
    public function index(Request $request)
    {
        $termo = trim((string) $request->query('q', ''));
        $resultados = collect();

        if ($termo !== '') {
            $cnpjNormalizado = DocumentoHelper::normalizarCnpj($termo);
            $cnpjFormatado = strlen($cnpjNormalizado) === 14
                ? DocumentoHelper::formatarCnpj($cnpjNormalizado)
                : null;

            $resultados = Requerimento::with(['empreendimento', 'setor', 'usuario', 'historicos'])
                ->where(function ($q) use ($termo, $cnpjFormatado) {
                    $q->where('numero_protocolo', $termo)
                      ->orWhere('licenca_numero', $termo)
                      ->orWhereHas('empreendimento', function ($eq) use ($termo, $cnpjFormatado) {
                          $eq->where('nome', 'LIKE', "%{$termo}%");
                          if ($cnpjFormatado) {
                              $eq->orWhere('cnpj', $cnpjFormatado);
                          } else {
                              $eq->orWhere('cnpj', 'LIKE', "%{$termo}%");
                          }
                      });
                })
                ->latest()
                ->take(20)
                ->get();
        }

        return view('publico.consulta', compact(
            'termo',
            'resultados'
        ));
    }

    public static function mascararTitularPublico(Requerimento $requerimento): string
    {
        if ($requerimento->empreendimento?->cnpj) {
            return $requerimento->empreendimento->nome . ' · CNPJ ' . $requerimento->empreendimento->cnpj;
        }

        if ($requerimento->empreendimento?->nome) {
            return $requerimento->empreendimento->nome . ' (Pessoa Física — dados pessoais protegidos pela LGPD)';
        }

        $nome = trim((string) ($requerimento->usuario?->nome ?? ''));
        if ($nome === '') {
            return 'Titular protegido (LGPD)';
        }

        $partes = preg_split('/\s+/', $nome);
        $iniciais = collect($partes)
            ->filter()
            ->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)) . '***')
            ->implode(' ');

        return $iniciais . ' (Pessoa Física — LGPD)';
    }
}
