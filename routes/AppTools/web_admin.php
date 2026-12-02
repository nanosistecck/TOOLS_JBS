<?php

use App\Http\Controllers\Admin\TemplatesController;
use App\Http\Controllers\Admin\UsersController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'master'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/usuarios', [UsersController::class, 'index'])->name('usuarios.index');

    Route::get('/usuarios/{user}/modelos', [TemplatesController::class, 'index'])->name('modelos');
    Route::post('/usuarios/{user}/modelos', [TemplatesController::class, 'store'])->name('modelos.store');
    Route::get('/usuarios/{user}/modelos/{template}/editar', [TemplatesController::class, 'edit'])->name('modelos.editar');
    Route::put('/usuarios/{user}/modelos/{template}', [TemplatesController::class, 'update'])->name('modelos.update');
    Route::delete('/usuarios/{user}/modelos/{template}', [TemplatesController::class, 'destroy'])->name('modelos.destroy');
    Route::post('/usuarios/{user}/modelos/{template}/toggle', [TemplatesController::class, 'toggle'])->name('modelos.toggle');
    Route::delete('/usuarios/{user}/modelos/{template}/arquivos/{file}', [TemplatesController::class, 'destroyFile'])->name('modelos.arquivos.destroy');
});
