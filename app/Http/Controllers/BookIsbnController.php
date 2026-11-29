<?php

namespace App\Http\Controllers;

use App\Services\GoogleBooksService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;

class BookIsbnController extends Controller
{
    /**
     * ISBN で Google Books API を検索し、フォーム入力用の書籍情報を JSON で返す。
     */
    public function __invoke(string $isbn, GoogleBooksService $googleBooks): JsonResponse
    {
        if (mb_strlen($isbn) !== 13) {
            return response()->json(['error' => 'ISBNは13桁で入力してください。'], 400);
        }

        try {
            $book = $googleBooks->findByIsbn($isbn);
        } catch (ConnectionException|RequestException $e) {
            report($e);

            return response()->json(['error' => '書籍情報を取得できませんでした。時間をおいて再度お試しください。'], 502);
        }

        if ($book === null) {
            return response()->json(['error' => '該当する書籍が見つかりませんでした。'], 404);
        }

        return response()->json($book);
    }
}
