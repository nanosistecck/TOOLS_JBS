<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;



use App\Http\Controllers\DocxController;
use App\Http\Controllers\SaveFileController;

Route::middleware('auth')->group(function () {
    Route::get('/editardoc', [DocxController::class, 'index'])->name('editarword.page');
    Route::post('/gerar-documentos', [DocxController::class, 'gerarDocumentos'])->name('gerar.documentos');

    Route::get('/file-save', [SaveFileController::class, 'fileSave'])->name('salvar.documentos');
    Route::post('/sendemail', [SaveFileController::class, 'enviarPorEmail'])->name('enviar.email');
});



use App\Http\Controllers\DocumentsController;
use App\Http\Controllers\DocumentTemplatesController;
use App\Http\Controllers\ConformidadeController;
use App\Http\Controllers\ConformidadeFilesController;

Route::middleware('auth')->group(function () {
    Route::get('/declaracao-conformidade', [ConformidadeController::class, 'index'])
        ->name('conformidade.index');

    Route::post('/declaracao-conformidade', [ConformidadeController::class, 'gerar'])
        ->name('conformidade.gerar');

    Route::get('/conformidade-file-save', [ConformidadeFilesController::class, 'fileSave'])->name('conformidade.salvar');
    Route::post('/conformidade-email', [ConformidadeFilesController::class, 'enviarPorEmail'])->name('conformidade.email');

    // Histórico, detalhes e download (rotas adicionais — as antigas permanecem)
    Route::get('/documentos/historico', [DocumentsController::class, 'index'])->name('documentos.historico');

    // Gestão de modelos (réguas antes de /documentos/{submission})
    Route::get('/documentos/modelos', [DocumentTemplatesController::class, 'index'])->name('documentos.modelos');
    Route::post('/documentos/modelos', [DocumentTemplatesController::class, 'store'])->name('documentos.modelos.store');
    Route::get('/documentos/modelos/{template}/editar', [DocumentTemplatesController::class, 'edit'])->name('documentos.modelos.editar');
    Route::put('/documentos/modelos/{template}', [DocumentTemplatesController::class, 'update'])->name('documentos.modelos.update');
    Route::delete('/documentos/modelos/{template}', [DocumentTemplatesController::class, 'destroy'])->name('documentos.modelos.destroy');
    Route::post('/documentos/modelos/{template}/toggle', [DocumentTemplatesController::class, 'toggle'])->name('documentos.modelos.toggle');
    Route::delete('/documentos/modelos/{template}/arquivos/{file}', [DocumentTemplatesController::class, 'destroyFile'])->name('documentos.modelos.arquivos.destroy');

    Route::delete('/documentos', [DocumentsController::class, 'destroyAll'])->name('documentos.destroyAll');
    Route::delete('/documentos/{submission}', [DocumentsController::class, 'destroy'])->name('documentos.destroy');

    Route::get('/documentos/{submission}/editar', [DocumentsController::class, 'edit'])->name('documentos.editar');
    Route::get('/documentos/{file}/download', [DocumentsController::class, 'download'])->name('documentos.download');
    Route::get('/documentos/{submission}', [DocumentsController::class, 'show'])->name('documentos.detalhes');
});


// rotas de testes #####################################################################################

/*
//testes
use App\Http\Controllers\DocxController_oficial;
use App\Http\Controllers\SaveFileController_oficial;


Route::get('/editardoc_teste', [DocxController_oficial::class, 'index'])->name('editarword.page_teste');
Route::post('/gerar-documentos_teste', [DocxController_oficial::class, 'gerarDocumentos'])->name('gerar.documentos_teste');

Route::get('/file-save_teste', [SaveFileController_oficial::class, 'fileSave'])->name('salvar.documentos_teste');
*/