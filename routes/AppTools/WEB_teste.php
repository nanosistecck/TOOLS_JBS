<?php
use App\Http\Controllers\testeController;
use App\Http\Controllers\BandMemberController;
use App\Http\Controllers\Pages\index\HomeContollerRoutes;
use Inertia\Inertia;



// auth
Route::middleware(['guest'])->group(function () {
    //Route::resource('bands', BandController::class);
});


// TESTES
Route::get('/teste', function () {
    return Inertia::render('Pages/testes/test');
})->name('test');

