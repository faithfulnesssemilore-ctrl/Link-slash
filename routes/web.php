<?php

use App\Http\Controllers\LinkController;
use App\Http\Controllers\RedirectController;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::view('/', 'landing')->name('home');

Route::get('ready', function (): JsonResponse {
    try {
        DB::select('select 1');
    } catch (Throwable) {
        return response()->json(['status' => 'unavailable'], 503);
    }

    return response()->json(['status' => 'ready']);
})->name('health.ready');

Route::middleware('auth')->group(function () {
    Route::get('dashboard', [LinkController::class, 'index'])->name('dashboard');
    Route::get('links', [LinkController::class, 'index'])->name('links.index');
    Route::post('links', [LinkController::class, 'store'])->middleware('throttle:link-management')->name('links.store');
    Route::patch('links/{shortLink}', [LinkController::class, 'update'])
        ->middleware('throttle:link-management')
        ->name('links.update');
    Route::post('links/{shortLink}/disable', [LinkController::class, 'disable'])
        ->middleware('throttle:link-management')
        ->name('links.disable');
});

require __DIR__.'/settings.php';

Route::post('shorten', [LinkController::class, 'createPublic'])
    ->middleware('throttle:public-shortening')
    ->name('shorten.public');

Route::get('{code}', RedirectController::class)
    ->where('code', '[A-Za-z0-9]{8}')
    ->name('short.redirect');
