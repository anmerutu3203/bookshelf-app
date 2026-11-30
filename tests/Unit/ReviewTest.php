<?php

namespace Tests\Unit;

use App\Models\Book;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_review_relations(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();
        $review = Review::factory()->for($user)->for($book)->create();
        $liker = User::factory()->create();
        $review->likedByUsers()->attach($liker);

        $this->assertTrue($review->user->is($user));
        $this->assertTrue($review->book->is($book));
        $this->assertSame([$liker->id], $review->likedByUsers->modelKeys());
    }

    public function test_deleting_review_also_deletes_likes(): void
    {
        $review = Review::factory()->create();
        $review->likedByUsers()->attach(User::factory()->create());

        $review->delete();

        $this->assertDatabaseCount('review_likes', 0);
    }
}
