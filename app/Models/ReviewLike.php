<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReviewLike extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'review_id',
    ];

    /**
     * このReviewLikeが属するテーブルを取得
     */
    public function users(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviews(): BelongsTo
    {
        return $this->belongsTo(Review::class);
    }
}
