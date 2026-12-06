<?php

namespace App\Models;

use App\Enums\ReadingPlanStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $target_date
 * @property Carbon|null $completed_at
 * @property Carbon|null $notified_at
 */
class ReadingPlan extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'book_id',
        'target_date',
        'completed_at',
        'notified_at',
    ];

    protected $casts = [
        'target_date' => 'date',
        'completed_at' => 'datetime',
        'notified_at' => 'datetime',
    ];

    /**
     * このReadingPlanが属するテーブルを取得
     */
    public function users(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function books(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    /**
     * 状態を動的に算出するアクセサ（Bladeの $plan->status に対応）
     */
    protected function status(): Attribute
    {
        return Attribute::make(
            get: function (): ReadingPlanStatus {
                if ($this->completed_at !== null) {
                    return ReadingPlanStatus::Completed;
                }

                // 読了予定日が「今日より前（昨日以前）」なら期限切れ
                if ($this->target_date->lt(today())) {
                    return ReadingPlanStatus::Overdue;
                }

                return ReadingPlanStatus::InProgress;
            }
        );
    }

    /**
     * ステータスでの絞り込み検索用スコープ（Bladeの <select> に対応）
     */
    public function scopeFilterByStatus(Builder $query, ?string $status): void
    {
        match ($status) {
            ReadingPlanStatus::Completed->value => $query->whereNotNull('completed_at'),
            ReadingPlanStatus::Overdue->value => $query->whereNull('completed_at')->whereDate('target_date', '<', today()),
            ReadingPlanStatus::InProgress->value => $query->whereNull('completed_at')->whereDate('target_date', '>=', today()),
            default => null,
        };
    }
}
