<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AjudaAcaoRequerimento extends Model
{
    protected $table = 'ajuda_acoes_requerimentos';

    protected $fillable = [
        'chave',
        'titulo',
        'descricao',
    ];
}
