<?php

namespace Tests\Unit;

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

    public function test_reading_plan_relations_and_casts(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();
        $plan = ReadingPlan::factory()->for($user)->for($book)->completed()->create()->fresh();

        $this->assertTrue($plan->user->is($user));
        $this->assertTrue($plan->book->is($book));
        $this->assertSame(ReadingPlanStatus::Completed, $plan->status);
        $this->assertInstanceOf(Carbon::class, $plan->target_date);
        $this->assertInstanceOf(Carbon::class, $plan->completed_at);
    }

    public function test_new_plan_is_in_progress_by_default(): void
    {
        $this->assertSame(ReadingPlanStatus::InProgress, (new ReadingPlan)->status);
    }

    public function test_of_status_filters_plans_and_null_returns_all(): void
    {
        ReadingPlan::factory()->create();
        $expired = ReadingPlan::factory()->expired()->create();

        $this->assertSame([$expired->id], ReadingPlan::ofStatus(ReadingPlanStatus::Expired)->get()->modelKeys());
        $this->assertSame(2, ReadingPlan::ofStatus(null)->count());
    }

    public function test_complete_sets_status_and_completed_at(): void
    {
        $this->freezeSecond();
        $plan = ReadingPlan::factory()->create();

        $plan->complete();

        $this->assertSame(ReadingPlanStatus::Completed, $plan->fresh()->status);
        $this->assertTrue($plan->fresh()->completed_at->equalTo(now()));
    }

    public function test_change_target_date_resumes_expired_plan_only_from_today(): void
    {
        $plan = ReadingPlan::factory()->expired()->create();

        $plan->changeTargetDate(today()->subDay());
        $this->assertSame(ReadingPlanStatus::Expired, $plan->fresh()->status);

        $plan->changeTargetDate(today());
        $this->assertSame(ReadingPlanStatus::InProgress, $plan->fresh()->status);
        $this->assertTrue($plan->fresh()->target_date->isToday());
    }

    public function test_is_blocked_from_resuming_when_same_user_is_reading_same_book(): void
    {
        $plan = ReadingPlan::factory()->expired()->create();
        // 他人の同じ書籍、自分の別の書籍、自分の読了済みの同じ書籍は妨げにならない
        ReadingPlan::factory()->for($plan->book)->create();
        ReadingPlan::factory()->for($plan->user)->create();
        ReadingPlan::factory()->for($plan->user)->for($plan->book)->completed()->create();
        $this->assertFalse($plan->isBlockedFromResuming());

        $inProgress = ReadingPlan::factory()->for($plan->user)->for($plan->book)->create();
        $this->assertTrue($plan->isBlockedFromResuming());
        $this->assertFalse($inProgress->isBlockedFromResuming());
    }

    public function test_plan_is_deleted_with_user_or_book(): void
    {
        ReadingPlan::factory()->create()->user->delete();
        ReadingPlan::factory()->create()->book->delete();

        $this->assertDatabaseCount('reading_plans', 0);
    }
}
