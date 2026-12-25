<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBookRequest;
use App\Models\Author;
use App\Models\Book;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class BookController extends Controller
{
    public function store(StoreBookRequest $request)
    {
        $validated = $request->validated();

        $book = DB::transaction(function () use ($validated) {
            $book = Book::create(Arr::except($validated, 'authors'));

            foreach ($validated['authors'] as $name) {
                $author = Author::firstOrCreate(['name' => $name]);
                $book->authors()->syncWithoutDetaching($author->id);
            }

            return $book;
        });

        return response()->json([
            'message' => 'Book created successfully.',
            'book' => $book->load(['category', 'authors']),
        ], 201);
    }
}