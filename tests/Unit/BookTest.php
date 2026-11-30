<?php

namespace Tests\Unit;

use App\Models\Book;
use App\Models\Genre;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookTest extends TestCase
{
    use RefreshDatabase;

    public function test_book_relations(): void
    {
        $book = Book::factory()->create();
        $genre = Genre::factory()->create();
        $book->genres()->attach($genre);
        $review = Review::factory()->for($book)->create();
        $fan = User::factory()->create();
        $fan->favoriteBooks()->attach($book);

        $this->assertInstanceOf(User::class, $book->user);
        $this->assertTrue($book->genres->contains($genre));
        $this->assertTrue($book->reviews->contains($review));
        $this->assertTrue($book->favoritedByUsers->contains($fan));
    }

    public function test_create_with_genres_saves_book_and_genres(): void
    {
        $user = User::factory()->create();
        $genres = Genre::factory()->count(2)->create();
        $attributes = Book::factory()->make()->only(['title', 'author', 'isbn', 'published_date']);

        $book = Book::createWithGenres($user, $attributes, $genres->pluck('id')->all());

        $this->assertSame($user->id, $book->user_id);
        $this->assertCount(2, $book->genres);
    }

    public function test_update_with_genres_replaces_genres(): void
    {
        $book = Book::factory()->create();
        $book->genres()->attach(Genre::factory()->create());
        $newGenre = Genre::factory()->create();

        $book->updateWithGenres(['title' => '新タイトル'], [$newGenre->id]);

        $this->assertSame('新タイトル', $book->fresh()->title);
        $this->assertSame([$newGenre->id], $book->genres()->pluck('genres.id')->all());
    }

    public function test_top_rated_orders_by_average_then_count_and_excludes_books_without_reviews(): void
    {
        [$low, $high, $highWithMoreReviews] = Book::factory()->count(3)->create();
        Book::factory()->create();
        Review::factory()->for($low)->create(['rating' => 3]);
        Review::factory()->for($high)->create(['rating' => 5]);
        Review::factory()->for($highWithMoreReviews)->count(2)->create(['rating' => 5]);

        $this->assertSame([$highWithMoreReviews->id, $high->id, $low->id], Book::topRated()->modelKeys());
        $this->assertSame([$highWithMoreReviews->id], Book::topRated(1)->modelKeys());
    }

    public function test_search_combines_keyword_and_genre(): void
    {
        $genre = Genre::factory()->create();
        $matched = Book::factory()->hasAttached($genre)->create(['title' => '検索対象の本']);
        $author = Book::factory()->create(['title' => '別の本', 'author' => '検索対象の著者']);
        Book::factory()->hasAttached($genre)->create(['title' => '無関係', 'author' => '無関係']);

        $this->assertEqualsCanonicalizing([$matched->id, $author->id], Book::search('検索対象', null)->get()->modelKeys());
        $this->assertSame([$matched->id], Book::search('検索対象', $genre->id)->get()->modelKeys());
        $this->assertSame(3, Book::search(null, null)->count());
    }

    public function test_sort_by_rating_puts_books_without_reviews_last(): void
    {
        $unrated = Book::factory()->create();
        $low = Book::factory()->has(Review::factory()->state(['rating' => 2]))->create();
        $high = Book::factory()->has(Review::factory()->state(['rating' => 5]))->create();

        $sorted = Book::withAvg('reviews', 'rating')->sortBy('rating')->get();

        $this->assertSame([$high->id, $low->id, $unrated->id], $sorted->modelKeys());
    }
}
