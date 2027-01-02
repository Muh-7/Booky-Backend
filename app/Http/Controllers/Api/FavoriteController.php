<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use Illuminate\Http\Request;

class FavoriteController extends Controller
{
    public function index(Request $request)
    {
        return $request->user()->favoriteBooks()->with(['category', 'authors'])->get();
    }

    public function store(Request $request, Book $book)
    {
        $request->user()->favoriteBooks()->syncWithoutDetaching($book->id);

        return response()->json(['message' => __('Book added to favorites.')]);
    }

    public function destroy(Request $request, Book $book)
    {
        $request->user()->favoriteBooks()->detach($book->id);

        return response()->json(['message' => __('Book removed from favorites.')]);
    }
}