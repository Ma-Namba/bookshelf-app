<?php

use App\Http\Controllers\BookController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\GenreController;
use App\Http\Controllers\RankingController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\ReviewLikeController;
use Illuminate\Support\Facades\Route;

// --------------------------------------------------
// 1. 公開ルート（未ログインでもアクセス可能）
// --------------------------------------------------
// トップページ（書籍一覧）
Route::get('/', [BookController::class, 'index'])->name('home');
Route::get('/books', [BookController::class, 'index'])->name('books.index');
Route::get('/ranking', [RankingController::class, 'index'])->name('ranking.index');

// --------------------------------------------------
// 2. 認証必須ルート（未ログイン時は /login へリダイレクト）
// --------------------------------------------------
Route::middleware('auth')->group(function (): void {
    // ▼ 必ず Route::get('/books/{book}') より上に書く！
    Route::get('/books/isbn/{isbn}', [BookController::class, 'fetchByIsbn'])->name('books.isbn');

    // 書籍CRUD
    Route::resource('books', BookController::class)->except(['index', 'show']);

    // ジャンル管理CRUD
    Route::resource('genres', GenreController::class);

    // レビュー機能
    Route::post('/books/{book}/reviews', [ReviewController::class, 'store'])->name('reviews.store');
    Route::get('/reviews/{review}/edit', [ReviewController::class, 'edit'])->name('reviews.edit');
    Route::put('/reviews/{review}', [ReviewController::class, 'update'])->name('reviews.update');
    Route::delete('/reviews/{review}', [ReviewController::class, 'destroy'])->name('reviews.destroy');

    // お気に入り・いいね機能
    Route::get('/favorites', [FavoriteController::class, 'index'])->name('favorites.index');
    Route::post('/books/{book}/favorites', [FavoriteController::class, 'toggle'])->name('favorites.toggle');
    Route::post('/reviews/{review}/like', [ReviewLikeController::class, 'toggle'])->name('reviews.like');

    // マイ読書レポート（本実装）
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');

    // Issue 10 で本実装する仮ルート
    Route::get('/reading-plans', fn () => response('Reading Plans', 200))->name('reading-plans.index');
    Route::get('/reading-plans/create', fn () => response('Create Plan', 200))->name('reading-plans.create');
    Route::get('/reading-plans/{readingPlan}/edit', fn () => response('Edit Plan', 200))->name('reading-plans.edit');
    Route::get('/notifications', fn () => response('Notifications', 200))->name('notifications.index');
    Route::patch('/notifications/{notification}/read', fn () => back())->name('notifications.read');
    Route::patch('/notifications/read-all', fn () => back())->name('notifications.read-all');
});

// 3. パラメータ付き公開ルート
// ▼ パラメータ付き公開ルートは一番下
Route::get('/books/{book}', [BookController::class, 'show'])->name('books.show');
