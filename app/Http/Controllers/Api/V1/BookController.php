<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\BookIndexRequest;
use App\Http\Requests\Api\V1\BookStoreRequest;
use App\Http\Requests\Api\V1\BookUpdateRequest;
use App\Http\Resources\BookResource;
use App\Models\Book;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class BookController extends Controller
{
    public function index(BookIndexRequest $request): AnonymousResourceCollection
    {
        $validated = $request->validated();

        $query = Book::with(['genres'])
            ->withAvg('reviews', 'rating')
            ->withCount('reviews');

        if (! empty($validated['keyword'])) {
            $keyword = $validated['keyword'];
            $query->where(function ($q) use ($keyword): void {
                $q->where('title', 'like', "%{$keyword}%")
                    ->orWhere('author', 'like', "%{$keyword}%");
            });
        }

        if (! empty($validated['genre_id'])) {
            $genreId = $validated['genre_id'];
            $query->whereHas('genres', fn ($q) => $q->where('genres.id', $genreId));
        }

        $perPage = $validated['per_page'] ?? 20; // ← クライアント確認で10->20に変更
        $books = $query->latest()->paginate($perPage);

        return BookResource::collection($books);
    }

    public function store(BookStoreRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $book = Book::create($validated);
        $book->genres()->sync($validated['genres']);
        $book->load('genres');

        return (new BookResource($book))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Book $book): BookResource
    {
        $book->load(['genres', 'reviews.user'])
            ->loadAvg('reviews', 'rating')
            ->loadCount('reviews');

        return new BookResource($book);
    }

    public function update(BookUpdateRequest $request, Book $book): BookResource
    {
        $validated = $request->validated();

        $book->update($validated);
        $book->genres()->sync($validated['genres']);
        $book->load('genres');

        return new BookResource($book);
    }

    public function destroy(Book $book): Response
    {
        $book->genres()->detach();
        $book->delete();

        return response()->noContent();
    }
}
