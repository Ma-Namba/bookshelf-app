<?php

use Illuminate\Support\Facades\Route;

// --------------------------------------------------
// 1. 公開ルート（未ログインでもアクセス可能）
// --------------------------------------------------
// トップページ（書籍一覧）
Route::get('/', fn () => response('Books Index', 200))->name('home');
Route::get('/books', fn () => response('Books Index', 200))->name('books.index');

// ランキング（公開ページ）
Route::get('/ranking', fn () => response('Ranking', 200))->name('ranking.index');

// --------------------------------------------------
// 2. 認証必須ルート（未ログイン時は /login へリダイレクト）
// --------------------------------------------------
Route::middleware('auth')->group(function (): void {
    // 書籍（登録・編集・更新・削除）※必ず /books/{book} より上に定義する
    Route::get('/books/create', fn () => response('Books Create', 200))->name('books.create');
    Route::post('/books', fn () => response('', 201))->name('books.store');
    Route::get('/books/{book}/edit', fn () => response('Books Edit', 200))->name('books.edit');
    Route::put('/books/{book}', fn () => response('', 200))->name('books.update');
    Route::delete('/books/{book}', fn () => response('', 200))->name('books.destroy');

    // ジャンル管理（全画面認証必須）
    Route::get('/genres', fn () => response('Genres Index', 200))->name('genres.index');
    Route::get('/genres/create', fn () => response('Genres Create', 200))->name('genres.create');
    Route::post('/genres', fn () => response('', 201))->name('genres.store');
    Route::get('/genres/{genre}', fn () => response('Genres Show', 200))->name('genres.show');
    Route::get('/genres/{genre}/edit', fn () => response('Genres Edit', 200))->name('genres.edit');
    Route::put('/genres/{genre}', fn () => response('', 200))->name('genres.update');
    Route::delete('/genres/{genre}', fn () => response('', 200))->name('genres.destroy');

    // レビュー編集
    Route::get('/reviews/{review}/edit', fn () => response('Reviews Edit', 200))->name('reviews.edit');

    // お気に入り一覧
    Route::get('/favorites', fn () => response('Favorites Index', 200))->name('favorites.index');
});

// --------------------------------------------------
// 3. パラメータ付き公開ルート（/books/create より必ず下に配置）
// --------------------------------------------------
Route::get('/books/{book}', fn () => response('Books Show', 200))->name('books.show');
