<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookGenre extends Model
{
    use HasFactory;

    protected $fillable = [
        'book_id',
        'genre_id',
    ];

    /**
     * このBookGenreが属するテーブルを取得
     */
    public function books(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function genres(): BelongsTo
    {
        return $this->belongsTo(Genre::class);
    }
}
