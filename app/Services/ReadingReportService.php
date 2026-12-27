<?php

namespace App\Services;

use App\Models\Review;
use App\Models\User;
use Illuminate\Support\Collection;

class ReadingReportService
{
    /**
     * 指定ユーザーの読書レポート用統計データを集計する
     *
     * @return array{
     *     summary: array{total_reviews: int, books_read: int, average_rating: float},
     *     rating_distribution: Collection<int, int>,
     *     top_rated_books: array<int, array{id: int, title: string, author: string, rating: int}>,
     *     genre_ratings: array<int, array{id: int, name: string, count: int, average_rating: float}>
     * }
     */
    public function getUserStats(User $user): array
    {
        $reviews = Review::with(['book.genres'])
            ->where('user_id', $user->id)
            ->get();

        // 1. 基本サマリー
        $totalReviews = $reviews->count();
        $booksRead = $reviews->pluck('book_id')->unique()->count();
        $averageRating = $totalReviews > 0 ? round((float) $reviews->avg('rating'), 1) : 0.0;

        // 2. 評価分布（インデックス0が★1、インデックス4が★5のCollection）
        $countsByRating = $reviews->countBy('rating');
        $ratingDistribution = collect([1, 2, 3, 4, 5])->map(
            fn(int $star): int => (int) ($countsByRating->get($star, 0))
        );

        // 3. 高評価書籍 TOP5（★4以上を評価降順・同率は書籍ID昇順、同一書籍の重複許容）
        $topRatedBooks = $reviews
            ->filter(fn(Review $review): bool => $review->rating >= 4 && $review->book !== null)
            ->sort(function (Review $a, Review $b): int {
                if ($a->rating !== $b->rating) {
                    return $b->rating <=> $a->rating;
                }

                return $a->book_id <=> $b->book_id;
            })
            ->take(5)
            ->map(function (Review $review): array {
                /** @var \App\Models\Book $book */
                $book = $review->book;

                return [
                    'id' => $book->id,
                    'title' => $book->title,
                    'author' => $book->author,
                    'rating' => (int) $review->rating,
                ];
            })
            ->values()
            ->all();

        // 4. ジャンル別評価傾向 TOP5（平均評価降順・同率はジャンルID昇順）
        $genreMap = [];
        foreach ($reviews as $review) {
            if ($review->book === null) {
                continue;
            }
            foreach ($review->book->genres as $genre) {
                if (!isset($genreMap[$genre->id])) {
                    $genreMap[$genre->id] = [
                        'id' => $genre->id,
                        'name' => $genre->name,
                        'ratings' => [],
                    ];
                }
                $genreMap[$genre->id]['ratings'][] = (int) $review->rating;
            }
        }

        $genreRatings = collect($genreMap)
            ->map(function (array $item): array {
                $count = count($item['ratings']);
                $avg = $count > 0 ? round(array_sum($item['ratings']) / $count, 1) : 0.0;

                return [
                    'id' => $item['id'],
                    'name' => $item['name'],
                    'count' => $count,
                    'average_rating' => $avg,
                ];
            })
            ->sort(function (array $a, array $b): int {
                if ($a['average_rating'] !== $b['average_rating']) {
                    return $b['average_rating'] <=> $a['average_rating'];
                }

                return $a['id'] <=> $b['id'];
            })
            ->take(5)
            ->values()
            ->all();

        return [
            'summary' => [
                'total_reviews' => $totalReviews,
                'books_read' => $booksRead,
                'average_rating' => $averageRating,
            ],
            'rating_distribution' => $ratingDistribution,
            'top_rated_books' => $topRatedBooks,
            'genre_ratings' => $genreRatings,
        ];
    }
}
