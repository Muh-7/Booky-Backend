<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBookRequest;
use App\Models\Author;
use App\Models\Book;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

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
            'message' => __('Book created successfully.'),
            'book' => $book->load(['category', 'authors']),
        ], 201);
    }
    


    public function index(Request $request)
    {
        $filters = $request->validate([
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'search' => ['nullable', 'string', 'max:255'],
        ]);

        return Book::with(['category', 'authors'])
            ->when($filters['category_id'] ?? null, fn ($query, $id) => $query->where('category_id', $id))
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->where(
                fn ($q) => $q->where('title', 'like', "%{$search}%")
                    ->orWhereHas('category', fn ($c) => $c->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('authors', fn ($a) => $a->where('name', 'like', "%{$search}%"))
            ))
            ->latest()
            ->paginate(15);
    }

    public function show(Book $book)
    {
        return $book->load(['category', 'authors']);
    }



}