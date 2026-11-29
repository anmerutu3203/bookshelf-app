<?php

namespace App\Http\Controllers;

use App\Http\Requests\BookRequest;
use App\Models\Book;
use App\Models\Genre;
use Illuminate\Http\Request;

class BookController extends Controller
{
    public function index(Request $request)
    {
        // keyword[]=x のような配列は画面でも扱えないため、文字列以外の条件は無視する
        $request->query->replace(array_filter($request->query(), 'is_string'));
        $genreId = filter_var($request->query('genre'), FILTER_VALIDATE_INT) ?: null;

        $books = Book::search($request->query('keyword'), $genreId)
            ->sortBy($request->query('sort'))
            ->with('genres')
            ->withAvg('reviews', 'rating')
            ->paginate(10)
            ->withQueryString();
        $genres = Genre::orderBy('id')->get();

        return view('books.index', compact('books', 'genres'));
    }

    public function show(Book $book)
    {
        $book->load(['genres', 'reviews.user', 'reviews.likedByUsers']);

        return view('books.show', compact('book'));
    }

    public function create()
    {
        $genres = Genre::orderBy('id')->get();

        return view('books.create', compact('genres'));
    }

    public function store(BookRequest $request)
    {
        $book = Book::createWithGenres(
            $request->user(),
            $request->safe()->except('genres'),
            $request->validated('genres'),
        );

        return redirect()->route('books.show', $book)->with('success', '書籍を登録しました');
    }

    public function edit(Book $book)
    {
        $this->authorize('update', $book);

        $book->load('genres');
        $genres = Genre::orderBy('id')->get();

        return view('books.edit', compact('book', 'genres'));
    }

    public function update(BookRequest $request, Book $book)
    {
        $this->authorize('update', $book);

        $book->updateWithGenres($request->safe()->except('genres'), $request->validated('genres'));

        return redirect()->route('books.show', $book)->with('success', '書籍情報を編集しました');
    }

    public function destroy(Book $book)
    {
        $this->authorize('delete', $book);

        // レビュー・いいね・お気に入り・ジャンル紐付けは外部キーの cascadeOnDelete で同時に削除される
        $book->delete();

        return redirect()->route('books.index')->with('success', '書籍を削除しました');
    }
}
