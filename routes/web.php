<?php

declare(strict_types=1);

use App\Http\Controllers\LibraryExportController;
use App\Models\CustomList;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

// Rutas públicas: portada informativa (sin sesión) / Dashboard (autenticado) y páginas legales.
Route::view('/', 'dashboard')->name('dashboard');
Route::view('/credits', 'legal.credits')->name('legal.credits');
Route::view('/privacy-policy', 'legal.privacy-policy')->name('legal.privacy');
Route::view('/terms', 'legal.terms')->name('legal.terms');

// Autenticación (solo invitados).
Route::middleware('guest')->group(function (): void {
    Route::view('/login', 'auth.login')->name('login');
    Route::view('/register', 'auth.register')->name('register');
    Route::redirect('/registro', '/register');
});

// Rutas protegidas: exigen sesión iniciada (Auth::id() estricto, sin fallbacks locales).
Route::middleware('auth')->group(function (): void {
    Route::view('/buscar', 'search')->name('search');
    Route::view('/biblioteca', 'library')->name('library');
    Route::view('/rafaga', 'burst')->name('burst');
    Route::view('/listas', 'lists')->name('lists.index');

    Route::get('/listas/{list}', function (CustomList $list): View {
        return view('lists-show', ['list' => $list]);
    })->name('lists.show');

    Route::view('/perfil', 'profile')->name('profile');
    Route::get('/perfil/exportar/{format}', LibraryExportController::class)
        ->whereIn('format', ['json', 'csv'])
        ->middleware('throttle:10,1')
        ->name('profile.export');

    Route::post('/logout', function (Request $request): RedirectResponse {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('dashboard');
    })->name('logout');
});
