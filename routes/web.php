<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\ArticleController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\RevisorController;
use Illuminate\Support\Facades\Route;

/*
 *  GLOBALI
 */

// Homepage
Route::get('/', [PublicController::class, 'homepage'])->name('homepage');
Route::get('/article/search', [PublicController::class, 'searchArticles'])->name('article.search');
Route::post('lang/{lang}', [PublicController::class, 'setLanguage'])->whereIn('lang', config('app.available_locales'))->name('setLocale');

// Articoli
Route::get('/articoli', [ArticleController::class, 'index'])->name('article.index');
Route::get('/articolo/{article}', [ArticleController::class, 'show'])->name('article.show');
Route::get('/categoria/{category}', [ArticleController::class, 'byCategory'])->name('article.byCategory');

// Come funziona
Route::get('/come-funziona', [PublicController::class, 'howItWorks'])->name('howItWorks');

/*
 *  CON MIDDLEWARE
 */

// post-auth
Route::middleware('auth')->group(function () {
    Route::get('/i-miei-articoli', [ArticleController::class, 'myArticles'])->name('article.myArticles');

    // preferiti
    Route::get('/i-miei-preferiti', [FavoriteController::class, 'index'])->name('favorites.index');

});

// post-auth + email verificata
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/create/article', [ArticleController::class, 'create'])->name('article.create');
    Route::get('/modifica/articolo/{article}', [ArticleController::class, 'edit'])->can('update', 'article')->name('article.edit');
    Route::delete('/articolo/{article}', [ArticleController::class, 'destroy'])->can('delete', 'article')->name('article.destroy');
    Route::get('/revisor/become', [RevisorController::class, 'become'])->name('revisor.become');
    Route::post('/revisor/request', [RevisorController::class, 'becomeMail'])->name('revisor.becomeMail');
    Route::view('/impostazioni', 'settings.index')->name('settings');
});

// solo revisori
Route::middleware(['auth', 'isRevisor'])->group(function () {
    Route::get('revisor/index', [RevisorController::class, 'index'])->name('revisor.index');
    Route::patch('/accept/{article}', [RevisorController::class, 'accept'])->name('revisor.accept');
    Route::patch('/reject/{article}', [RevisorController::class, 'reject'])->name('revisor.reject');
    Route::patch('/revisione/{revision}/accept', [RevisorController::class, 'acceptRevision'])->name('revisor.acceptRevision');
    Route::patch('/revisione/{revision}/reject', [RevisorController::class, 'rejectRevision'])->name('revisor.rejectRevision');
    Route::patch('/revisor/annulla', [RevisorController::class, 'undo'])->name('revisor.undo');
});

// solo admin
Route::middleware(['auth', 'isAdmin'])->group(function () {
    // la mail può aprire solo un link (GET), quindi la promozione passa da una pagina di conferma
    Route::get('/admin/candidature/{token}', [AdminController::class, 'confirmRevisor'])->middleware('signed:relative')->name('admin.confirmRevisor');
    Route::post('/admin/candidature/{token}', [AdminController::class, 'makeRevisor'])->name('admin.makeRevisor');
});

// messaggi tra acquirente e venditore
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/messaggi', [\App\Http\Controllers\MessageController::class, 'index'])->name('messages.index');
    Route::get('/messaggi/{conversation}', [\App\Http\Controllers\MessageController::class, 'show'])->can('view', 'conversation')->name('messages.show');
    Route::post('/annunci/{article}/conversazione', [\App\Http\Controllers\MessageController::class, 'start'])->name('messages.start');
});
