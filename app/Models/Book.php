<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property Carbon|null $published_date // 応用要件：published_date: NOT NULL → nullable に変更のため
 * @property-read float|int|string|null $reviews_avg_rating
 * @property-read int|null $reviews_count
 */
class Book extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'title',
        'author',
        'isbn',
        'published_date',
        'description',
        'image_url',
    ];

    protected $casts = [
        'published_date' => 'date',
    ];

    /**
     * このBookが属するテーブルを取得
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * このBookに属するテーブルを取得
     */
    public function favorites(): HasMany
    {
        return $this->hasMany(Favorite::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function readingPlans(): HasMany
    {
        return $this->hasMany(ReadingPlan::class);
    }

    public function reviewLikes(): HasMany
    {
        return $this->hasMany(ReviewLike::class);
    }

    public function genres(): BelongsToMany
    {
        return $this->belongsToMany(Genre::class);
    }

    /**
     * キーワード検索・ジャンル絞り込み・ソート用ローカルスコープ
     *
     * @param  Builder<Book>  $query
     * @param  array<string, mixed>  $filters
     */
    public function scopeSearch(Builder $query, array $filters): void
    {
        // 1. キーワード検索（title または author の部分一致）
        if (! empty($filters['keyword'])) {
            $keyword = $filters['keyword'];
            $query->where(function (Builder $q) use ($keyword): void {
                $q->where('title', 'like', "%{$keyword}%")
                    ->orWhere('author', 'like', "%{$keyword}%");
            });
        }

        // 2. ジャンルフィルタ
        if (! empty($filters['genre'])) {
            $genreId = $filters['genre'];
            $query->whereHas('genres', fn (Builder $q) => $q->where('genres.id', $genreId));
        }

        // 3. ソート順（newestに対応）
        $sort = $filters['sort'] ?? 'newest';

        match ($sort) {
            'oldest' => $query->oldest(),
            'title' => $query->orderBy('title'),
            'rating' => $query->orderByRaw('reviews_avg_rating IS NULL ASC')
                ->orderByDesc('reviews_avg_rating')
                ->orderBy('id'),
            default => $query->latest(),
        };
    }
}
