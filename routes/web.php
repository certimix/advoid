<?php

use App\Livewire\Agenda\AgendaIndex;
use App\Livewire\Agenda\CompromissoForm;
use App\Livewire\Atendimentos\AtendimentoForm;
use App\Livewire\Atendimentos\AtendimentoIndex;
use App\Livewire\Atendimentos\AtendimentoShow;
use App\Livewire\Dashboard;
use App\Livewire\Processos\ProcessoForm;
use App\Livewire\Processos\ProcessoIndex;
use App\Livewire\Processos\ProcessoShow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route(Auth::check() ? 'dashboard' : 'login'));

/* Autenticação simples (sem Breeze) */
Route::middleware('guest')->group(function () {
    Route::get('/login', fn () => view('auth.login'))->name('login');

    Route::post('/login', function (Request $request) {
        $cred = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($cred + ['ativo' => true], $request->boolean('remember'))) {
            $request->session()->regenerate();
            return redirect()->intended(route('dashboard'));
        }

        return back()->withErrors(['email' => 'Credenciais inválidas.'])->onlyInput('email');
    })->middleware('throttle:5,1');
});

Route::post('/logout', function (Request $request) {
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();
    return redirect()->route('login');
})->name('logout')->middleware('auth');

/* Agenda em link secreto: o Google e o Outlook leem sem fazer login */
Route::get('/agenda/{token}.ics', \App\Http\Controllers\FeedAgenda::class)
    ->where('token', '[A-Za-z0-9]{20,64}')
    ->middleware('throttle:60,1')
    ->name('agenda.feed');

/* Aplicação */
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', Dashboard::class)->name('dashboard');

    Route::get('/processos', ProcessoIndex::class)->name('processos.index');
    Route::get('/processos/novo', ProcessoForm::class)->name('processos.create');
    Route::get('/processos/{processo}/editar', ProcessoForm::class)->name('processos.edit');
    Route::get('/processos/kanban', \App\Livewire\Processos\ProcessoKanban::class)->name('processos.kanban');
    Route::get('/processos/{processo}', ProcessoShow::class)->name('processos.show');

    Route::get('/atendimentos', AtendimentoIndex::class)->name('atendimentos.index');
    Route::get('/atendimentos/novo', AtendimentoForm::class)->name('atendimentos.create');
    Route::get('/atendimentos/{atendimento}/editar', AtendimentoForm::class)->name('atendimentos.edit');
    Route::get('/atendimentos/{atendimento}', AtendimentoShow::class)->name('atendimentos.show');

    Route::get('/agenda', AgendaIndex::class)->name('agenda.index');
    Route::get('/agenda/novo', CompromissoForm::class)->name('agenda.create');
    Route::get('/agenda/{compromisso}/editar', CompromissoForm::class)->name('agenda.edit');
});

Route::middleware('auth')->group(function () {
    Route::get('/financeiro', \App\Livewire\Financeiro\FinanceiroIndex::class)->name('financeiro.index');
    Route::get('/financeiro/novo', \App\Livewire\Financeiro\LancamentoForm::class)->name('financeiro.create');
    Route::get('/financeiro/{lancamento}/editar', \App\Livewire\Financeiro\LancamentoForm::class)->name('financeiro.edit');
    Route::get('/financeiro/{lancamento}/recibo', \App\Http\Controllers\Recibo::class)->middleware('can:financeiro.gerir')->name('financeiro.recibo');
});

Route::middleware('auth')->group(function () {
    Route::get('/clientes', \App\Livewire\Clientes\ClienteIndex::class)->name('clientes.index');
    Route::get('/clientes/novo', \App\Livewire\Clientes\ClienteForm::class)->name('clientes.create');
    Route::get('/clientes/{cliente}/editar', \App\Livewire\Clientes\ClienteForm::class)->name('clientes.edit');
    Route::get('/clientes/{cliente}', \App\Livewire\Clientes\ClienteShow::class)->name('clientes.show');
});

Route::middleware('auth')->group(function () {
    Route::get('/dna', \App\Livewire\Dna\ModeloIndex::class)->name('dna.index');
    Route::get('/dna/novo', \App\Livewire\Dna\ModeloForm::class)->name('dna.create');
    Route::get('/dna/{modelo}/editar', \App\Livewire\Dna\ModeloForm::class)->name('dna.edit');
});

Route::middleware('auth')->group(function () {
    Route::get('/publicacoes', \App\Livewire\Publicacoes\PublicacaoIndex::class)->name('publicacoes.index');
    Route::get('/publicacoes/nova', \App\Livewire\Publicacoes\PublicacaoForm::class)->name('publicacoes.create');
    Route::get('/publicacoes/{publicacao}/editar', \App\Livewire\Publicacoes\PublicacaoForm::class)->name('publicacoes.edit');

    Route::get('/equipes', \App\Livewire\Equipes\EquipeIndex::class)->name('equipes.index');
    Route::get('/equipes/nova', \App\Livewire\Equipes\EquipeForm::class)->name('equipes.create');
    Route::get('/equipes/{equipe}/editar', \App\Livewire\Equipes\EquipeForm::class)->name('equipes.edit');

    Route::get('/escritorio', \App\Livewire\Escritorio\EscritorioSettings::class)->name('escritorio.settings');

    Route::get('/usuarios', \App\Livewire\Usuarios\UsuarioIndex::class)->name('usuarios.index');
    Route::get('/relatorios', \App\Livewire\Relatorios\RelatorioIndex::class)->name('relatorios.index');

    Route::get('/busca', \App\Livewire\Busca\BuscaGlobal::class)->name('busca');
    Route::get('/historico', \App\Livewire\Auditoria\AuditoriaIndex::class)->name('auditoria.index');
    Route::get('/agenda-exportar', \App\Http\Controllers\ExportarAgenda::class)->name('agenda.exportar');

    Route::get('/tarefas', \App\Livewire\Tarefas\TarefaPainel::class)->name('tarefas.index');

    Route::get('/documentos', \App\Livewire\Documentos\DocumentoPainel::class)->name('documentos.index');
    Route::get('/documentos/gerar', \App\Livewire\Documentos\GerarDocumento::class)->name('documentos.gerar');
    Route::get('/documentos/{documento}/baixar', \App\Http\Controllers\BaixarDocumento::class)->name('documentos.baixar');

    Route::get('/minha-conta', \App\Livewire\Conta\MinhaConta::class)->name('conta');

    Route::get('/prazos', \App\Livewire\Prazos\CalculadoraPrazos::class)->name('prazos.calculadora');
    Route::get('/prazos/calendario', \App\Livewire\Prazos\CalendarioForenseIndex::class)->name('prazos.calendario');
});
