<?php

namespace App\Http\Controllers;

use App\Http\Requests\BookRequest;
use App\Http\Requests\BookSearchRequest;
use App\Models\Book;
use App\Models\Genre;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
// app/Http/Controllers/BookController.php の use 宣言に追加
use App\Services\GoogleBooksService;
use Illuminate\Http\JsonResponse;

class BookController extends Controller
{
    /**
     * Display a listing of the resource.
     * index() メソッドを更新し、BookSearchRequest で検証した条件を Book::search() に渡し、
     * あわせてプルダウン用の $genres もビューへ渡します。
     */
    public function index(BookSearchRequest $request): View
    {
        $validated = $request->validated();

        $books = Book::with(['genres'])
            ->withAvg('reviews', 'rating')
            ->search($validated)
            ->paginate(10)
            ->withQueryString();

        $genres = Genre::all();

        return view('books.index', compact('books', 'genres'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        $genres = Genre::all();

        return view('books.create', compact('genres'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(BookRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        /** @var User $user */
        $user = $request->user();

        $book = $user->books()->create($validated);
        $book->genres()->sync($validated['genres']);

        return redirect()
            ->route('books.index')
            ->with('success', '書籍を登録しました。');
    }

    /**
     * Display the specified resource.
     */
    public function show(Book $book): View
    {
        $book->load(['genres', 'reviews.user', 'reviews.likedByUsers']);

        return view('books.show', compact('book'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Book $book): View
    {
        Gate::authorize('update', $book);

        $genres = Genre::all();

        return view('books.edit', compact('book', 'genres'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(BookRequest $request, Book $book): RedirectResponse
    {
        Gate::authorize('update', $book);

        $validated = $request->validated();
        $book->update($validated);
        $book->genres()->sync($validated['genres']);

        return redirect()
            ->route('books.show', $book)
            ->with('success', '書籍を更新しました。');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Book $book): RedirectResponse
    {
        Gate::authorize('delete', $book);

        $book->delete();

        return redirect()
            ->route('books.index')
            ->with('success', '書籍を削除しました。');
    }

    // BookController クラス内にメソッドを追加
    public function fetchByIsbn(string $isbn, GoogleBooksService $googleBooksService): JsonResponse
    {
        if (preg_match('/^\d{13}$/', $isbn) !== 1) {
            return response()->json([
                'error' => 'ISBNは13桁で入力してください。',
            ], 422);
        }

        try {
            $bookData = $googleBooksService->fetchByIsbn($isbn);
        } catch (\RuntimeException $e) {
            $status = $e->getCode() === 429 ? 429 : 500;

            return response()->json([
                'error' => $e->getMessage(),
            ], $status);
        }

        if ($bookData === null) {
            return response()->json([
                'error' => '書籍が見つかりませんでした。',
            ], 404);
        }

        return response()->json($bookData, 200);
    }


}
