<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\sendEmailController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

use App\Http\Controllers\Pages\index\HomeContollerRoutes;
use App\Http\Controllers\EventController;

Route::view('/sobre', 'site.about')->name('site.about');

Route::get('/sitemap.xml', function () {
    $location = htmlspecialchars(rtrim(config('app.url'), '/') . '/sobre', ENT_XML1 | ENT_QUOTES, 'UTF-8');

    return response('<?xml version="1.0" encoding="UTF-8"?>' .
        '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"><url><loc>' .
        $location . '</loc></url></urlset>', 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
})->name('site.sitemap');


Route::middleware('auth')->group(function () {
    Route::get('/', [HomeContollerRoutes::class, 'index'])->name('index.home');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// EMAIL
route::post('/', [sendEmailController::class, 'Send'])->name('sendEmail');
route::get('/viewemail', [sendEmailController::class, 'view'])->name('viewemail');


//app
Route::get('/manifest.json', function () {
    return response()->json(json_decode(file_get_contents(public_path('manifest.json'))));
});

Route::get('/service-worker.js', function () {
    return response(file_get_contents(public_path('service-worker.js')), 200)
        ->header('Content-Type', 'application/javascript');
});



require __DIR__ . '/auth.php';
require __DIR__ . '/appTools.php';
require __DIR__ . '/google.php';


Route::get('/storage/{path}', function ($path) {
    if (preg_match('#^users/(\d+)/#', $path, $matches) && (int) $matches[1] !== (int) auth()->id()) {
        abort(403);
    }

    $root = realpath(storage_path('app/public'));
    $file = realpath(storage_path('app/public/' . $path));

    if ($root === false || $file === false || !str_starts_with($file, $root . DIRECTORY_SEPARATOR)) {
        abort(404);
    }

    return response()->file($file);
})->where('path', '.*')->middleware('auth');
