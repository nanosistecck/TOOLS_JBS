<?php

use App\Http\Controllers\Admin\UsersController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'master'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/usuarios', [UsersController::class, 'index'])->name('usuarios.index');
});
