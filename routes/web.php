<?php

use App\Http\Controllers\AdminAlertaController;
use App\Http\Controllers\AdminAuditoriaController;
use App\Http\Controllers\AdminCargoController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\ConsultaPublicaController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\SocialiteController;
use App\Http\Controllers\EnvioEmailController;
use App\Http\Controllers\NotificacaoCidadaoController;
use App\Http\Controllers\RequerimentoController;
use App\Http\Controllers\RequerimentoRascunhoController;
use App\Http\Controllers\RequerimentoPdfController;
use App\Http\Controllers\AdminConsultaController;
use App\Http\Controllers\AdminSetorController;
use App\Http\Controllers\ResponsavelSetorController;
use App\Http\Controllers\UsersController;
use App\Http\Controllers\DocumentoRequerimentoController;
use App\Http\Controllers\EmpreendimentoController;
use App\Http\Controllers\PerfilController;

/*
|--------------------------------------------------------------------------
| REDIRECIONAMENTO INICIAL
|--------------------------------------------------------------------------
*/
// Route::redirect('/', '/login');
Route::get('/', function () {
    return view('home');
})->name('home');

Route::get('/consulta-publica', [ConsultaPublicaController::class, 'index'])->name('consulta-publica.index');
/*
|--------------------------------------------------------------------------
| LOGIN & AUTENTICAÇÃO — SECAMB (Prefeitura Municipal de Seabra)
|--------------------------------------------------------------------------
| Todos os perfis (cidadão, servidor, admin) fazem login com e-mail e senha.
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', function () {
        return view('auth.login');
    })->name('login');

    Route::post('/login', [LoginController::class, 'login']);

    Route::get('/register', [RegisterController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [RegisterController::class, 'register'])->name('register.submit');
});

Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

/*
|--------------------------------------------------------------------------
| LOGIN SOCIAL — GOOGLE (somente cidadãos)
|--------------------------------------------------------------------------
*/
Route::get('/auth/google', [SocialiteController::class, 'redirectToGoogle'])->name('auth.google');
Route::get('/auth/google/callback', [SocialiteController::class, 'handleGoogleCallback'])->name('auth.google.callback');

/*
|--------------------------------------------------------------------------
| MEU PERFIL & DADOS CADASTRAIS (todos os usuários autenticados)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth'])->group(function () {
    Route::get('/perfil', [PerfilController::class, 'index'])->name('perfil.index');
    Route::get('/perfil/editar', [PerfilController::class, 'edit'])->name('perfil.edit');
    Route::put('/perfil', [PerfilController::class, 'update'])->name('perfil.update');
    Route::get('/perfil/senha', [PerfilController::class, 'editSenha'])->name('perfil.senha');
    Route::put('/perfil/senha', [PerfilController::class, 'updateSenha'])->name('perfil.senha.update');
});

/*
|--------------------------------------------------------------------------
| COMPLETAR PERFIL — cidadãos com login social
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:cidadao'])->group(function () {
    Route::get('/perfil/completar', [PerfilController::class, 'completar'])->name('perfil.completar');
    Route::post('/perfil/completar', [PerfilController::class, 'salvar'])->name('perfil.completar.salvar');
});

/*
|--------------------------------------------------------------------------
| PAINEL ADMINISTRATIVO
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/admin', function () {
        return redirect()->route('admin.dashboard');
    });

    Route::redirect('/admin/profile', '/perfil')->name('admin.adminProfile');

    Route::get('/admin/dashboard', [AdminDashboardController::class, 'index'])
        ->name('admin.dashboard');
    Route::patch('/admin/historico/{requerimento}/caracterizacao', [RequerimentoController::class, 'atualizarCaracterizacao'])
        ->name('admin.historico.caracterizacao');

    // Gerenciamento de Setores e Assuntos de Requerimentos
    Route::get('/admin/setores/criar', [AdminSetorController::class, 'create'])->name('admin.setores.create');
    Route::post('/admin/setores', [AdminSetorController::class, 'store'])->name('admin.setores.store');
    Route::get('/admin/modelos', [AdminSetorController::class, 'index'])->name('admin.modelos.index');

});

Route::middleware(['auth', 'permissao:usuarios.gerenciar'])->group(function () {
    Route::get('/admin/usuarios', [UsersController::class, 'index'])->name('admin.users.index');
    Route::get('/admin/usuarios/registrar', [UsersController::class, 'create'])->name('admin.users.register');
    Route::post('/admin/usuarios/registrar', [UsersController::class, 'store'])->name('admin.users.criar-usuario');
    Route::get('/admin/usuarios/{usuario}/editar', [UsersController::class, 'edit'])->name('admin.users.edit');
    Route::put('/admin/usuarios/{usuario}', [UsersController::class, 'update'])->name('admin.users.update');
    Route::patch('/admin/usuarios/{usuario}/status', [UsersController::class, 'toggleAtivo'])->name('admin.users.toggle-ativo');
});

Route::middleware(['auth', 'permissao:cargos.gerenciar'])->group(function () {
    Route::get('/admin/cargos', [AdminCargoController::class, 'index'])->name('admin.cargos.index');
    Route::get('/admin/cargos/criar', [AdminCargoController::class, 'create'])->name('admin.cargos.create');
    Route::post('/admin/cargos', [AdminCargoController::class, 'store'])->name('admin.cargos.store');
    Route::get('/admin/cargos/{cargo}/editar', [AdminCargoController::class, 'edit'])->name('admin.cargos.edit');
    Route::put('/admin/cargos/{cargo}', [AdminCargoController::class, 'update'])->name('admin.cargos.update');
    Route::delete('/admin/cargos/{cargo}', [AdminCargoController::class, 'destroy'])->name('admin.cargos.destroy');
    Route::get('/admin/prazos', [AdminCargoController::class, 'prazos'])->name('admin.prazos.index');
    Route::put('/admin/prazos', [AdminCargoController::class, 'atualizarModoOperacao'])->name('admin.prazos.update');
    Route::put('/admin/cargos-configuracao/modo', [AdminCargoController::class, 'atualizarModoOperacao'])->name('admin.cargos.modo-operacao');
});

Route::middleware(['auth', 'permissao:alerta.enviar,cargos.gerenciar'])->group(function () {
    Route::get('/admin/alertas', [AdminAlertaController::class, 'index'])->name('admin.alertas.index');
    Route::get('/admin/alertas/criar', [AdminAlertaController::class, 'create'])->name('admin.alertas.create');
    Route::post('/admin/alertas', [AdminAlertaController::class, 'store'])->name('admin.alertas.store');
    Route::get('/admin/alertas/{regra}/editar', [AdminAlertaController::class, 'edit'])->name('admin.alertas.edit');
    Route::put('/admin/alertas/{regra}', [AdminAlertaController::class, 'update'])->name('admin.alertas.update');
    Route::delete('/admin/alertas/{regra}', [AdminAlertaController::class, 'destroy'])->name('admin.alertas.destroy');
    Route::post('/admin/alertas/executar', [AdminAlertaController::class, 'executarAgora'])->name('admin.alertas.executar');
});

Route::middleware(['auth', 'permissao:auditoria.ver'])->group(function () {
    Route::get('/admin/auditoria', [AdminAuditoriaController::class, 'index'])->name('admin.auditoria.index');
});

Route::middleware(['auth', 'role:admin,servidor'])->group(function () {
    Route::get('/admin/consultar-requerimentos', [AdminConsultaController::class, 'index'])
        ->name('admin.consultar-requerimentos');
    Route::get('/admin/historico/{id}', [RequerimentoController::class, 'showHistorico'])
        ->name('admin.historico');
});

// Administradores e responsáveis podem editar apenas os dados do próprio setor.
Route::middleware(['auth', 'setor.config'])->group(function () {
    Route::get('/admin/setores', [AdminSetorController::class, 'index'])->name('admin.setores.index');
    Route::get('/admin/setores/{id}/editar', [AdminSetorController::class, 'edit'])->name('admin.setores.edit');
    Route::get('/admin/setores/{id}/visualizar-formulario', [AdminSetorController::class, 'visualizarFormulario'])->name('admin.setores.visualizar-formulario');
    Route::put('/admin/setores/{id}', [AdminSetorController::class, 'update'])->name('admin.setores.update');
    Route::get('/admin/setores/{id}/assuntos/criar', [AdminSetorController::class, 'createAssunto'])->name('admin.setores.assuntos.create');
    Route::post('/admin/setores/{id}/assuntos', [AdminSetorController::class, 'storeAssunto'])->name('admin.setores.assuntos.store');
    Route::put('/admin/assuntos/{id}', [AdminSetorController::class, 'updateAssunto'])->name('admin.assuntos.update');
    Route::delete('/admin/assuntos/{id}', [AdminSetorController::class, 'destroyAssunto'])->name('admin.assuntos.destroy');
    Route::post('/admin/assunto-requerimento/{id}/reordenar/{direcao}', [AdminSetorController::class, 'reordenarAssuntos'])
        ->name('admin.reordenarAssunto');
    Route::post('/admin/assuntos/{assuntoId}/documentos', [AdminSetorController::class, 'storeDocumento'])->name('admin.documentos.store');
    Route::put('/admin/documentos/{id}', [AdminSetorController::class, 'updateDocumento'])->name('admin.documentos.update');
    Route::delete('/admin/documentos/{id}', [AdminSetorController::class, 'destroyDocumento'])->name('admin.documentos.destroy');
    Route::get('/admin/modelos/{id}/editar', [AdminSetorController::class, 'edit'])->name('admin.modelos.edit');
    Route::put('/admin/modelos/{id}', [AdminSetorController::class, 'update'])->name('admin.modelos.update');
    Route::post('/admin/modelos/{id}/assuntos', [AdminSetorController::class, 'storeAssunto'])->name('admin.modelos.assuntos.store');
});

Route::middleware(['auth', 'role:servidor'])->group(function () {
    Route::get('/servidor/dashboard', [AdminDashboardController::class, 'index'])
        ->name('servidor.dashboard');
});

/*
|--------------------------------------------------------------------------
| PAINEL / SETOR - RESPONSÁVEL
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'responsavel'])->group(function () {
    Route::get('/setor/{setor_id}/dashboard', [ResponsavelSetorController::class, 'index'])
        ->name('setor.responsavel.dashboard');
    Route::get('setor/{setor}/requerimentos/{requerimento}', [ResponsavelSetorController::class, 'show'])
    ->whereNumber('requerimento')
    ->name('setor.requerimentos.show');
    Route::patch('/setor/{setor}/requerimentos/{requerimento}/atualizarStatus', [ResponsavelSetorController::class, 'atualizarStatus'])
    ->name('setor.requerimentos.atualizarStatus');
    Route::post('/setor/{setor}/requerimentos/{requerimento}/anexar-documento', [ResponsavelSetorController::class, 'anexarDocumento'])
    ->name('setor.requerimentos.anexarDocumento');
    Route::post('/setor/{setor}/requerimentos/{requerimento}/encaminhar', [ResponsavelSetorController::class, 'encaminhar'])
    ->name('setor.requerimentos.encaminhar');
    Route::post('/setor/{setor}/requerimentos/{requerimento}/responder-encaminhamento', [ResponsavelSetorController::class, 'responderEncaminhamento'])
    ->name('setor.requerimentos.responderEncaminhamento');
    Route::post('/setor/{setor}/requerimentos/{requerimento}/prorrogar', [ResponsavelSetorController::class, 'prorrogarComplementacao'])
    ->name('setor.requerimentos.prorrogar');
    Route::patch('/setor/{setor}/requerimentos/{requerimento}/documentos-solicitados/{historico}/prazo', [ResponsavelSetorController::class, 'editarPrazoDocumento'])
    ->name('setor.requerimentos.documento-prazo');
    Route::post('/setor/{setor}/requerimentos/{requerimento}/atribuir-tecnico', [ResponsavelSetorController::class, 'atribuirTecnico'])
    ->name('setor.requerimentos.atribuirTecnico');
    Route::post('/setor/{setor}/requerimentos/{requerimento}/alertar-cidadao', [ResponsavelSetorController::class, 'enviarAlertaManual'])
    ->name('setor.requerimentos.alertarCidadao');
    Route::post('/setor/{setor}/requerimentos/{requerimento}/dom', [ResponsavelSetorController::class, 'registrarPublicacaoDom'])
    ->name('setor.requerimentos.dom');
});

/*
|--------------------------------------------------------------------------
| PAINEL / PROCESSOS - CIDADÃO
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:cidadao,tecnico', 'perfil.completo'])->group(function () {
    Route::post('/requerimentos/cidadao/enviar-email', [EnvioEmailController::class, 'enviar'])->name('cidadao.enviar-email');
    Route::get('/requerimentos/cidadao/rascunhos/{setor}', [RequerimentoRascunhoController::class, 'show'])->name('requerimentos.rascunhos.show');
    Route::put('/requerimentos/cidadao/rascunhos/{setor}', [RequerimentoRascunhoController::class, 'salvar'])->name('requerimentos.rascunhos.salvar');
    Route::delete('/requerimentos/cidadao/rascunhos/{setor}', [RequerimentoRascunhoController::class, 'destruir'])->name('requerimentos.rascunhos.destruir');
    Route::post('/requerimentos/cidadao/rascunhos/{setor}/arquivos', [RequerimentoRascunhoController::class, 'salvarArquivos'])->name('requerimentos.rascunhos.arquivos.salvar');
    Route::get('/requerimentos/cidadao/rascunhos/{setor}/arquivos/{arquivo}', [RequerimentoRascunhoController::class, 'baixarArquivo'])->name('requerimentos.rascunhos.arquivos.baixar');
    Route::get('/requerimentos/cidadao/novo', [RequerimentoController::class, 'create'])->name('requerimentos.cidadao.novo');
    Route::get('/requerimentos/cidadao/meusRequerimentos', [RequerimentoController::class, 'index'])->name('requerimentos.cidadao.meusRequerimentos');
    Route::get('/requerimentos/cidadao/visualizar/{requerimento}', [RequerimentoController::class, 'show'])
        ->name('requerimentos.cidadao.visualizar');
    Route::post('/requerimentos/{requerimento}/reenviar', [RequerimentoController::class, 'reenviarRequerimento'])->name('requerimentos.reenviar');
    Route::post('/requerimentos/{requerimento}/recurso', [RequerimentoController::class, 'protocolarRecurso'])->name('requerimentos.recurso');
});

/*
|--------------------------------------------------------------------------
| EMPREENDIMENTOS - GESTÃO E REPRESENTAÇÃO
|--------------------------------------------------------------------------
*/
Route::middleware(['auth'])->group(function () {
    Route::get('/empreendimentos', [EmpreendimentoController::class, 'index'])->name('empreendimentos.index');
    Route::get('/empreendimentos/buscar', [EmpreendimentoController::class, 'buscar'])->name('empreendimentos.buscar');
    Route::get('/empreendimentos/novo', [EmpreendimentoController::class, 'create'])->name('empreendimentos.create');
    Route::post('/empreendimentos', [EmpreendimentoController::class, 'store'])->name('empreendimentos.store');
    Route::get('/empreendimentos/{empreendimento}/editar', [EmpreendimentoController::class, 'edit'])->name('empreendimentos.edit');
    Route::put('/empreendimentos/{empreendimento}', [EmpreendimentoController::class, 'update'])->name('empreendimentos.update');
    Route::post('/empreendimentos/{empreendimento}/vincular', [EmpreendimentoController::class, 'solicitarRepresentacao'])->name('empreendimentos.vincular');
    Route::post('/empreendimentos/{empreendimento}/tecnicos', [EmpreendimentoController::class, 'adicionarTecnico'])->name('empreendimentos.tecnicos.adicionar');
    Route::delete('/empreendimentos/{empreendimento}/tecnicos/{tecnico}', [EmpreendimentoController::class, 'removerTecnico'])->whereNumber('tecnico')->name('empreendimentos.tecnicos.remover');

    Route::get('/meus-alertas', [NotificacaoCidadaoController::class, 'index'])->name('cidadao.alertas.index');
    Route::post('/meus-alertas/{notificacao}/ler', [NotificacaoCidadaoController::class, 'marcarLida'])->name('cidadao.alertas.ler');
    Route::post('/meus-alertas/ler-todas', [NotificacaoCidadaoController::class, 'marcarTodasLidas'])->name('cidadao.alertas.ler-todas');
});

/*
|--------------------------------------------------------------------------
| PAINEL / PROCESSOS - SERVIDOR (TÉCNICO MUNICIPAL)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:servidor'])->group(function () {
    Route::get('/requerimentos/servidor', function () {
        return redirect()->route('servidor.dashboard');
    })->name('requerimentos.servidor');
});

/*
|--------------------------------------------------------------------------
| VISUALIZAÇÃO DE BLADE & GERAÇÃO DE PDF
|--------------------------------------------------------------------------
*/
Route::middleware(['auth'])->group(function () {
    Route::get('/requerimentos/visualizar-blade', [RequerimentoPdfController::class, 'visualizarBlade'])
        ->middleware('perfil.completo')
        ->name('requerimentos.visualizar-blade');
    Route::get('/requerimentos/gerar-pdf', [RequerimentoPdfController::class, 'gerarPdf'])
        ->middleware('perfil.completo')
        ->name('requerimentos.gerar-pdf');
    Route::get('/requerimentos/{id}/gerar-comprovante', [RequerimentoPdfController::class, 'gerarComprovante'])->name('requerimentos.gerar-comprovante');

    /*
    |--------------------------------------------------------------------------
    | GESTÃO DE DOCUMENTOS DO HISTÓRICO & TRAMITAÇÃO
    |--------------------------------------------------------------------------
    */
    Route::get('/documentos/{documento}/visualizar', [DocumentoRequerimentoController::class, 'visualizar'])
        ->name('documentos.preview');
    Route::get('/documentos/{documento}/baixar', [DocumentoRequerimentoController::class, 'baixar'])
        ->name('documentos.download');
});
