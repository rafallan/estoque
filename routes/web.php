<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\PermissionController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EstoqueController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PdvController;
use App\Http\Controllers\ProdutoController;
use App\Http\Controllers\RelatorioController;
use Illuminate\Support\Facades\Route;

// Vitrine pública do supermercado (única rota pública de conteúdo)
Route::get('/', [HomeController::class, 'index'])->name('home');

Route::middleware(['auth'])->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Módulo: Catálogo (Produtos, Categorias, Promoções)
    Route::middleware(['permission:view_produtos'])->group(function () {
        Route::get('catalogo', [ProdutoController::class, 'index'])->name('catalogo.index');
    });

    Route::post('catalogo/produtos', [ProdutoController::class, 'store'])
        ->middleware('permission:create_produtos')
        ->name('catalogo.produtos.store');

    Route::put('catalogo/produtos/{produto}', [ProdutoController::class, 'update'])
        ->middleware('permission:edit_produtos')
        ->name('catalogo.produtos.update');

    Route::delete('catalogo/produtos/{produto}', [ProdutoController::class, 'destroy'])
        ->middleware('permission:delete_produtos')
        ->name('catalogo.produtos.destroy');

    Route::post('catalogo/categorias', [ProdutoController::class, 'storeCategoria'])
        ->middleware('permission:create_produtos')
        ->name('catalogo.categorias.store');

    Route::put('catalogo/categorias/{categoria}', [ProdutoController::class, 'updateCategoria'])
        ->middleware('permission:edit_produtos')
        ->name('catalogo.categorias.update');

    Route::delete('catalogo/categorias/{categoria}', [ProdutoController::class, 'destroyCategoria'])
        ->middleware('permission:delete_produtos')
        ->name('catalogo.categorias.destroy');

    Route::post('catalogo/promocoes', [ProdutoController::class, 'storePromocao'])
        ->middleware('permission:manage_promocoes')
        ->name('catalogo.promocoes.store');

    Route::put('catalogo/promocoes/{promocao}', [ProdutoController::class, 'updatePromocao'])
        ->middleware('permission:manage_promocoes')
        ->name('catalogo.promocoes.update');

    Route::delete('catalogo/promocoes/{promocao}', [ProdutoController::class, 'destroyPromocao'])
        ->middleware('permission:manage_promocoes')
        ->name('catalogo.promocoes.destroy');

    // Módulo: Controle de Estoque e Lotes
    Route::get('estoque', [EstoqueController::class, 'index'])
        ->middleware('permission:view_estoque')
        ->name('estoque.index');

    Route::post('estoque/entrada', [EstoqueController::class, 'registrarEntrada'])
        ->middleware('permission:add_estoque_entrada')
        ->name('estoque.entrada.store');

    Route::post('estoque/perda', [EstoqueController::class, 'registrarPerda'])
        ->middleware('permission:add_estoque_perda')
        ->name('estoque.perda.store');

    Route::post('estoque/lotes', [EstoqueController::class, 'storeLote'])
        ->middleware('permission:manage_lotes')
        ->name('estoque.lotes.store');

    Route::delete('estoque/lotes/{lote}', [EstoqueController::class, 'destroyLote'])
        ->middleware('permission:manage_lotes')
        ->name('estoque.lotes.destroy');

    // Módulo: Frente de Caixa (PDV)
    Route::middleware(['permission:operate_pdv'])->group(function () {
        Route::get('pdv', [PdvController::class, 'index'])->name('pdv.index');
        Route::post('pdv/caixa/abrir', [PdvController::class, 'abrirCaixa'])->name('pdv.caixa.abrir');
        Route::post('pdv/caixa/{sessaoCaixa}/fechar', [PdvController::class, 'fecharCaixa'])->name('pdv.caixa.fechar');
        Route::post('pdv/vendas', [PdvController::class, 'finalizarVenda'])->name('pdv.vendas.store');
    });

    // Criação de novos guichês físicos restrita a Gerente/Admin
    Route::post('pdv/caixas', [PdvController::class, 'storeCaixa'])
        ->middleware('role:Admin|Gerente')
        ->name('pdv.caixas.store');

    Route::post('pdv/vendas/{venda}/cancelar', [PdvController::class, 'cancelarVenda'])
        ->middleware('permission:cancel_venda')
        ->name('pdv.vendas.cancelar');

    // Módulo: Relatórios
    Route::get('relatorios', [RelatorioController::class, 'index'])
        ->middleware('permission:view_relatorio_vendas|view_relatorio_estoque')
        ->name('relatorios.index');

    Route::get('relatorios/exportar-vendas', [RelatorioController::class, 'exportarVendas'])
        ->middleware('permission:view_relatorio_vendas')
        ->name('relatorios.exportar-vendas');

    Route::get('relatorios/exportar-estoque', [RelatorioController::class, 'exportarEstoque'])
        ->middleware('permission:view_relatorio_estoque')
        ->name('relatorios.exportar-estoque');

    // Módulo: Gestão de Acesso (exclusivo para o administrador supremo — papel Admin)
    Route::middleware(['role:Admin'])->group(function () {
        Route::redirect('usuarios', '/acesso/usuarios');

        Route::prefix('acesso')->name('acesso.')->group(function () {
            Route::get('usuarios', [UserController::class, 'index'])->name('usuarios.index');
            Route::post('usuarios', [UserController::class, 'store'])->name('usuarios.store');
            Route::put('usuarios/{user}', [UserController::class, 'update'])->name('usuarios.update');
            Route::delete('usuarios/{user}', [UserController::class, 'destroy'])->name('usuarios.destroy');

            Route::get('papeis', [RoleController::class, 'index'])->name('papeis.index');
            Route::post('papeis', [RoleController::class, 'store'])->name('papeis.store');
            Route::put('papeis/{role}', [RoleController::class, 'update'])->name('papeis.update');
            Route::delete('papeis/{role}', [RoleController::class, 'destroy'])->name('papeis.destroy');

            Route::get('permissoes', [PermissionController::class, 'index'])->name('permissoes.index');
            Route::post('permissoes', [PermissionController::class, 'store'])->name('permissoes.store');
            Route::put('permissoes/{permission}', [PermissionController::class, 'update'])->name('permissoes.update');
            Route::delete('permissoes/{permission}', [PermissionController::class, 'destroy'])->name('permissoes.destroy');

            Route::get('auditoria', AuditLogController::class)->name('auditoria.index');
        });
    });
});

require __DIR__.'/settings.php';
