<?php

use App\Http\Controllers\BookController;
use App\Http\Controllers\GenreController;
use Illuminate\Support\Facades\Route;

// --------------------------------------------------
// 1. 公開ルート（未ログインでもアクセス可能）
// --------------------------------------------------
// トップページ（書籍一覧）
Route::get('/', [BookController::class, 'index'])->name('home');
Route::get('/books', [BookController::class, 'index'])->name('books.index');
Route::get('/ranking', fn () => response('Ranking', 200))->name('ranking.index');

// --------------------------------------------------
// 2. 認証必須ルート（未ログイン時は /login へリダイレクト）
// --------------------------------------------------
Route::middleware('auth')->group(function (): void {
    // 書籍（登録・編集・更新・削除）※必ず /books/{book} より上に定義する
    // 書籍CRUD（create / store / edit / update / destroy）
    Route::resource('books', BookController::class)->except(['index', 'show']);

    // ジャンル管理（全画面認証必須）
    Route::resource('genres', GenreController::class);

    // Issue 5 で本実装するルート（books/show.blade.php 表示時のルート未定義エラー防止）
    Route::post('/books/{book}/favorites', fn () => back())->name('favorites.toggle');
    Route::post('/books/{book}/reviews', fn () => back())->name('reviews.store');
    Route::get('/reviews/{review}/edit', fn () => response('Reviews Edit', 200))->name('reviews.edit');
    Route::delete('/reviews/{review}', fn () => back())->name('reviews.destroy');
    Route::post('/reviews/{review}/like', fn () => back())->name('reviews.like');

    // お気に入り一覧
    Route::get('/favorites', fn () => response('Favorites Index', 200))->name('favorites.index');
});

// 3. パラメータ付き公開ルート（/books/create より必ず下に配置）
Route::get('/books/{book}', [BookController::class, 'show'])->name('books.show');
