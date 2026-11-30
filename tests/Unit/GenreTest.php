<?php

namespace Tests\Unit;

use App\Models\Book;
use App\Models\Genre;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GenreTest extends TestCase
{
    use RefreshDatabase;

    public function test_genre_has_books(): void
    {
        $genre = Genre::factory()->create();
        $book = Book::factory()->create();
        Book::factory()->create();
        $genre->books()->attach($book);

        $this->assertSame([$book->id], $genre->books->modelKeys());
    }

    public function test_delete_if_unused_deletes_genre_without_books(): void
    {
        $genre = Genre::factory()->create();

        $this->assertTrue($genre->deleteIfUnused());
        $this->assertModelMissing($genre);
    }

    public function test_delete_if_unused_keeps_genre_with_books(): void
    {
        $genre = Genre::factory()->create();
        $genre->books()->attach(Book::factory()->create());

        $this->assertFalse($genre->deleteIfUnused());
        $this->assertModelExists($genre);
    }

    public function test_foreign_key_restricts_deleting_genre_with_books(): void
    {
        $genre = Genre::factory()->create();
        $genre->books()->attach(Book::factory()->create());

        $this->expectException(QueryException::class);
        $genre->delete();
    }
}
