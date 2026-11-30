<?php

namespace Tests\Unit;

use App\Models\Book;
use App\Models\ReadingPlan;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_relations(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->for($user)->create();
        $review = Review::factory()->for($user)->create();
        $plan = ReadingPlan::factory()->for($user)->create();
        $favoriteBook = Book::factory()->create();
        $likedReview = Review::factory()->create();
        $user->favoriteBooks()->attach($favoriteBook);
        $user->likedReviews()->attach($likedReview);

        $this->assertSame([$book->id], $user->books->modelKeys());
        $this->assertSame([$review->id], $user->reviews->modelKeys());
        $this->assertSame([$plan->id], $user->readingPlans->modelKeys());
        $this->assertSame([$favoriteBook->id], $user->favoriteBooks->modelKeys());
        $this->assertSame([$likedReview->id], $user->likedReviews->modelKeys());
    }

    public function test_password_is_hashed_and_hidden(): void
    {
        $user = User::create(['name' => '山田太郎', 'email' => 'test@example.com', 'password' => 'secret-pass']);

        $this->assertNotSame('secret-pass', $user->password);
        $this->assertTrue(Hash::check('secret-pass', $user->password));
        $this->assertArrayNotHasKey('password', $user->toArray());
        $this->assertArrayNotHasKey('remember_token', User::factory()->create()->toArray());
    }

    public function test_toggle_favorite_returns_true_when_added_and_false_when_removed(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();

        $this->assertTrue($user->toggleFavorite($book));
        $this->assertTrue($user->favoriteBooks()->whereKey($book)->exists());
        $this->assertFalse($user->toggleFavorite($book));
        $this->assertFalse($user->favoriteBooks()->whereKey($book)->exists());
        $this->assertTrue($user->toggleFavorite($book));
    }
}
