<?php

namespace Tests\Unit\Models;

use App\Enums\ReadingPlanStatus;
use App\Models\Book;
use App\Models\ReadingPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ReadingPlanTest extends TestCase
{
    use RefreshDatabase;

    public function test_リレーションが正しく取得できること(): void
    {
        $plan = ReadingPlan::factory()->create();

        $this->assertInstanceOf(User::class, $plan->user);
        $this->assertInstanceOf(Book::class, $plan->book);
    }

    public function test_日付カラムが_carbonインスタンスにキャストされること(): void
    {
        $plan = ReadingPlan::factory()->create([
            'target_date' => '2026-12-31',
            'completed_at' => '2026-12-01 10:00:00',
            'notified_at' => '2026-12-02 09:00:00',
        ]);

        $this->assertInstanceOf(Carbon::class, $plan->target_date);
        $this->assertInstanceOf(Carbon::class, $plan->completed_at);
        $this->assertInstanceOf(Carbon::class, $plan->notified_at);
    }

    public function test_reading_planモデル_statusアクセサが正しく状態を判定すること(): void
    {
        // 1. 完了日時が入っていれば「完了」（期日が過去でも完了が優先される）
        $completedPlan = ReadingPlan::factory()->create([
            'target_date' => today()->subDay(),
            'completed_at' => now(),
        ]);
        $this->assertSame(ReadingPlanStatus::Completed, $completedPlan->status);

        // 2. 未完了かつ期日が「今日」なら「進行中」（境界値テスト）
        $todayPlan = ReadingPlan::factory()->create([
            'target_date' => today(),
            'completed_at' => null,
        ]);
        $this->assertSame(ReadingPlanStatus::InProgress, $todayPlan->status);

        // 3. 未完了かつ期日が「昨日」なら「期限切れ」（境界値テスト）
        $overduePlan = ReadingPlan::factory()->create([
            'target_date' => today()->subDay(),
            'completed_at' => null,
        ]);
        $this->assertSame(ReadingPlanStatus::Overdue, $overduePlan->status);
    }

    public function test_reading_planモデル_filter_by_statusスコープで正しく絞り込みできること(): void
    {
        ReadingPlan::factory()->create(['target_date' => today(), 'completed_at' => null]); // 進行中
        ReadingPlan::factory()->create(['target_date' => today()->subDay(), 'completed_at' => null]); // 期限切れ
        ReadingPlan::factory()->create(['target_date' => today(), 'completed_at' => now()]); // 完了

        $this->assertCount(1, ReadingPlan::filterByStatus(ReadingPlanStatus::InProgress->value)->get());
        $this->assertCount(1, ReadingPlan::filterByStatus(ReadingPlanStatus::Overdue->value)->get());
        $this->assertCount(1, ReadingPlan::filterByStatus(ReadingPlanStatus::Completed->value)->get());
        $this->assertCount(3, ReadingPlan::filterByStatus(null)->get());
    }
}
