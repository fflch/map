<?php

use App\Http\Controllers\AcessoController;
use App\Http\Controllers\ArquivoController;
use App\Http\Controllers\CatalogoController;
use App\Http\Controllers\EdicaoController;
use App\Http\Controllers\HistoricoController;
use App\Http\Controllers\ImportacaoController;
use App\Http\Controllers\LegadoController;
use App\Http\Controllers\PaginaController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\RegistroController;
use App\Http\Controllers\XmlController;
use Illuminate\Support\Facades\Route;

// ---------------------------------------------------------------- Portal público
Route::get('/', [PortalController::class, 'inicio'])->name('inicio');
Route::get('/portal', [PortalController::class, 'mosaico'])->name('mosaico');
Route::get('/mapa', [PortalController::class, 'mapa'])->name('mapa');
Route::view('/ajuda', 'ajuda')->name('ajuda');

Route::get('/catalogo', [CatalogoController::class, 'index'])->name('catalogo.index');
Route::get('/catalogo.xml', [CatalogoController::class, 'xml'])->name('catalogo.xml');
Route::get('/catalogo/{codigo}.xml', [CatalogoController::class, 'fichaXml'])->name('catalogo.ficha-xml');
Route::get('/catalogo/{codigo}', [CatalogoController::class, 'show'])->name('catalogo.show');

Route::get('/xml', XmlController::class)->name('xml.index');

Route::get('/edicoes/{edicao}', [EdicaoController::class, 'show'])->name('edicoes.show')->whereNumber('edicao');
Route::get('/edicoes/{edicao}/baixar/{formato}', [EdicaoController::class, 'baixar'])->name('edicoes.baixar')->whereNumber('edicao');

Route::get('/arquivos/{arquivo}/{nome?}', [ArquivoController::class, 'show'])->name('arquivos.show')->whereNumber('arquivo');
Route::get('/paginas/{pagina}', [PaginaController::class, 'show'])->name('paginas.show');

// ---------------------------------------------------------------- Edição: só entra quem está em SENHAUNICA_ADMINS ou liberado em Acessos
Route::middleware('auth')->group(function () {
    Route::get('/fichas/nova', [RegistroController::class, 'create'])->name('registros.create');
    Route::post('/fichas', [RegistroController::class, 'store'])->name('registros.store');
    Route::get('/fichas/lixeira', [RegistroController::class, 'lixeira'])->name('lixeira');
    Route::post('/fichas/lixeira/{id}/restaurar', [RegistroController::class, 'restaurar'])->name('registros.restaurar');
    Route::get('/fichas/{registro}/editar', [RegistroController::class, 'edit'])->name('registros.edit');
    Route::put('/fichas/{registro}', [RegistroController::class, 'update'])->name('registros.update');
    Route::delete('/fichas/{registro}', [RegistroController::class, 'destroy'])->name('registros.destroy');
    Route::get('/fichas/{registro}/xml', [RegistroController::class, 'editarXml'])->name('registros.xml');
    Route::put('/fichas/{registro}/xml', [RegistroController::class, 'salvarXml'])->name('registros.salvar-xml');

    Route::post('/fichas/{registro}/edicoes', [EdicaoController::class, 'store'])->name('edicoes.store');
    Route::get('/edicoes/{edicao}/editar', [EdicaoController::class, 'edit'])->name('edicoes.edit');
    Route::put('/edicoes/{edicao}', [EdicaoController::class, 'update'])->name('edicoes.update');
    Route::delete('/edicoes/{edicao}', [EdicaoController::class, 'destroy'])->name('edicoes.destroy');
    Route::post('/edicoes/{id}/restaurar', [EdicaoController::class, 'restaurar'])->name('edicoes.restaurar');
    Route::get('/edicoes/{edicao}/xml', [EdicaoController::class, 'editarXml'])->name('edicoes.xml');
    Route::put('/edicoes/{edicao}/xml', [EdicaoController::class, 'salvarXml'])->name('edicoes.salvar-xml');
    Route::get('/edicoes/{edicao}/palavras/{palavra}', [EdicaoController::class, 'palavra'])->name('edicoes.palavra');
    Route::patch('/edicoes/{edicao}/palavras/{palavra}', [EdicaoController::class, 'salvarPalavra']);

    Route::get('/importar', [ImportacaoController::class, 'create'])->name('importar');
    Route::post('/importar', [ImportacaoController::class, 'store']);

    Route::get('/biblioteca', [ArquivoController::class, 'index'])->name('arquivos.index');
    Route::get('/biblioteca.json', [ArquivoController::class, 'lista'])->name('arquivos.lista');
    Route::post('/arquivos', [ArquivoController::class, 'store'])->name('arquivos.store');
    Route::put('/arquivos/{arquivo}', [ArquivoController::class, 'update'])->name('arquivos.update');
    Route::delete('/arquivos/{arquivo}', [ArquivoController::class, 'destroy'])->name('arquivos.destroy');

    Route::get('/paginas', [PaginaController::class, 'index'])->name('paginas.index');
    Route::get('/pagina-nova', [PaginaController::class, 'create'])->name('paginas.create');
    Route::post('/paginas', [PaginaController::class, 'store'])->name('paginas.store');
    Route::get('/paginas/{pagina}/editar', [PaginaController::class, 'edit'])->name('paginas.edit');
    Route::put('/paginas/{pagina}', [PaginaController::class, 'update'])->name('paginas.update');
    Route::delete('/paginas/{pagina}', [PaginaController::class, 'destroy'])->name('paginas.destroy');

    Route::get('/historico', [HistoricoController::class, 'index'])->name('historico.index');
    Route::get('/historico/{versao}', [HistoricoController::class, 'show'])->name('historico.show')->whereNumber('versao');
    Route::get('/acessos', [AcessoController::class, 'index'])->name('acessos.index');
    Route::post('/acessos', [AcessoController::class, 'store'])->name('acessos.store');
    Route::patch('/acessos/{acesso}', [AcessoController::class, 'update'])->name('acessos.update');

    Route::post('/historico/{versao}/restaurar', [HistoricoController::class, 'restaurar'])->name('historico.restaurar')->whereNumber('versao');
});

// ---------------------------------------------------------------- Endereços do site antigo (/MAP.html, /MAP/0031_dip.html...)
Route::fallback(LegadoController::class);
