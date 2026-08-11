<?php

use Illuminate\Support\Facades\Route;
use App\Livewire\Clientes\Index as ClientesIndex;
use App\Livewire\Clientes\Create as ClientesCreate;
use App\Livewire\Clientes\Prontuario as ClientesProntuario;
use App\Livewire\Procedimentos\Index as ProcedimentosIndex;
use App\Livewire\Procedimentos\Create as ProcedimentosCreate;
use App\Livewire\Procedimentos\Edit as ProcedimentosEdit;
use App\Livewire\Agendamentos\Index as AgendamentosIndex;
use App\Livewire\Agendamentos\Create as AgendamentosCreate;
use App\Livewire\Agendamentos\Edit as AgendamentosEdit;
use App\Livewire\CategoriasFinanceiras\Index as CategoriasFinanceirasIndex;
use App\Livewire\CategoriasFinanceiras\Create as CategoriasFinanceirasCreate;
use App\Livewire\CategoriasFinanceiras\Edit as CategoriasFinanceirasEdit;
use App\Livewire\Entradas\Index as EntradasIndex;
use App\Livewire\Entradas\Create as EntradasCreate;
use App\Livewire\Entradas\Edit as EntradasEdit;
use App\Livewire\Saidas\Index as SaidasIndex;
use App\Livewire\Saidas\Create as SaidasCreate;
use App\Livewire\Saidas\Edit as SaidasEdit;
use App\Livewire\Orcamentos\Index as OrcamentosIndex;
use App\Livewire\Orcamentos\Create as OrcamentosCreate;
use App\Livewire\Orcamentos\Edit as OrcamentosEdit;
use App\Livewire\Compras\Index as ComprasIndex;
use App\Livewire\Compras\Create as ComprasCreate;
use App\Livewire\Produtos\Index as ProdutosIndex;
use App\Livewire\Produtos\Create as ProdutosCreate;
use App\Livewire\Produtos\Edit as ProdutosEdit;
use App\Livewire\Fornecedores\Index as FornecedoresIndex;
use App\Livewire\Fornecedores\Create as FornecedoresCreate;
use App\Livewire\Fornecedores\Edit as FornecedoresEdit;
use App\Livewire\Dashboard;
use App\Livewire\SubscriptionBlocked;
use App\Http\Controllers\MonthlyReportPdfController;
use App\Http\Controllers\TreatmentPlanPdfController;
use App\Http\Controllers\LeadController;

// A landing é pública e é a porta de entrada do produto. Antes a raiz redirecionava direto
// pro login, então a página nunca chegava a ser vista por um visitante.
Route::view('/', 'welcome')->name('landing');

// Único endpoint público que grava no banco. Sem limite, qualquer script inunda `leads` e
// afoga os contatos reais no meio do lixo — 5 envios por minuto por IP é folgado pra uma
// pessoa preenchendo o formulário e inviável pra um bot.
Route::post('/leads', [LeadController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('leads.store');

Route::get('/assinatura-bloqueada', SubscriptionBlocked::class)
    ->middleware(['auth'])
    ->name('subscription.blocked');

Route::middleware(['auth', 'subscription.active'])
    ->group(function () {
        Route::get('dashboard', Dashboard::class)->name('dashboard');
        Route::get('dashboard/relatorio.pdf', MonthlyReportPdfController::class)->name('dashboard.relatorio');

        Route::get('/clientes', ClientesIndex::class)->name('clientes.index');
        Route::get('/clientes/criar', ClientesCreate::class)->name('clientes.create');
        // whereNumber pra "criar" nunca ser confundido com um id de paciente, independente
        // da ordem em que as rotas forem registradas aqui.
        Route::get('/clientes/{customer}', ClientesProntuario::class)->name('clientes.show')->whereNumber('customer');

        Route::get('/procedimentos', ProcedimentosIndex::class)->name('procedimentos.index');
        Route::get('/procedimentos/criar', ProcedimentosCreate::class)->name('procedimentos.create');
        Route::get('/procedimentos/{procedure}/editar', ProcedimentosEdit::class)->name('procedimentos.edit');

        Route::get('/agendamentos', AgendamentosIndex::class)->name('agendamentos.index');
        Route::get('/agendamentos/criar', AgendamentosCreate::class)->name('agendamentos.create');
        Route::get('/agendamentos/{patientSchedule}/editar', AgendamentosEdit::class)->name('agendamentos.edit');

        Route::get('/orcamentos', OrcamentosIndex::class)->name('orcamentos.index');
        Route::get('/orcamentos/criar', OrcamentosCreate::class)->name('orcamentos.create');
        Route::get('/orcamentos/{treatmentPlan}/editar', OrcamentosEdit::class)->name('orcamentos.edit');
        Route::get('/orcamentos/{treatmentPlan}.pdf', TreatmentPlanPdfController::class)->name('orcamentos.pdf');

        Route::get('/entradas', EntradasIndex::class)->name('entradas.index');
        Route::get('/entradas/criar', EntradasCreate::class)->name('entradas.create');
        Route::get('/entradas/{revenue}/editar', EntradasEdit::class)->name('entradas.edit');

        Route::get('/categorias-financeiras', CategoriasFinanceirasIndex::class)->name('categorias-financeiras.index');
        Route::get('/categorias-financeiras/criar', CategoriasFinanceirasCreate::class)->name('categorias-financeiras.create');
        Route::get('/categorias-financeiras/{financialCategory}/editar', CategoriasFinanceirasEdit::class)->name('categorias-financeiras.edit');

        Route::get('/saidas', SaidasIndex::class)->name('saidas.index');
        Route::get('/saidas/criar', SaidasCreate::class)->name('saidas.create');
        Route::get('/saidas/{expense}/editar', SaidasEdit::class)->name('saidas.edit');

        Route::get('/compras', ComprasIndex::class)->name('compras.index');
        Route::get('/compras/criar', ComprasCreate::class)->name('compras.create');

        Route::get('/produtos', ProdutosIndex::class)->name('produtos.index');
        Route::get('/produtos/criar', ProdutosCreate::class)->name('produtos.create');
        Route::get('/produtos/{product}/editar', ProdutosEdit::class)->name('produtos.edit');

        Route::get('/fornecedores', FornecedoresIndex::class)->name('fornecedores.index');
        Route::get('/fornecedores/criar', FornecedoresCreate::class)->name('fornecedores.create');
        Route::get('/fornecedores/{supplier}/editar', FornecedoresEdit::class)->name('fornecedores.edit');

        Route::view('profile', 'profile')->name('profile');
    });

require __DIR__.'/auth.php';
