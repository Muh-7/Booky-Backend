<?php

namespace App\Http\Controllers\Api;

use App\Enums\BorrowStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\BorrowRequest;
use App\Models\BorrowRequestItem;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function summary(Request $request)
    {
        $validated = $request->validate([
            'from' => ['required', 'date_format:Y-m-d'],
            'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);

        $period = $this->period($validated);

        $requests = BorrowRequest::whereBetween('created_at', $period)->get();

        $items = BorrowRequestItem::whereHas('borrowRequest', fn ($query) => $query
            ->whereBetween('created_at', $period)
            ->where('status', '!=', BorrowStatus::Preparing));

        $paidItems = BorrowRequestItem::whereHas('borrowRequest', fn ($query) => $query
            ->whereBetween('created_at', $period)
            ->where('payment_status', PaymentStatus::Paid));

        return response()->json([
            'from' => $validated['from'],
            'to' => $validated['to'],
            'total_requests' => $requests->count(),
            'preparing_requests' => $requests->where('status', BorrowStatus::Preparing)->count(),
            'sent_requests' => $requests->where('status', BorrowStatus::Sent)->count(),
            'received_requests' => $requests->where('status', BorrowStatus::Received)->count(),
            'borrowed_books' => (int) (clone $items)->sum('quantity'),
            'returned_books' => (int) (clone $items)->whereNotNull('returned_at')->sum('quantity'),
            'paid_amount' => number_format((float) $paidItems->sum(DB::raw('quantity * price_at_request')), 2, '.', ''),
        ]);
    }

    public function topBooks(Request $request)
    {
        $validated = $request->validate([
            'from' => ['required', 'date_format:Y-m-d'],
            'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);

        $period = $this->period($validated);

        $borrowedInPeriod = fn ($query) => $query->whereHas('borrowRequest', fn ($q) => $q
            ->whereBetween('created_at', $period)
            ->where('status', '!=', BorrowStatus::Preparing));

        $books = Book::select('id', 'title')
            ->whereHas('borrowRequestItems', $borrowedInPeriod)
            ->withCount(['borrowRequestItems as requests_count' => $borrowedInPeriod])
            ->withSum(['borrowRequestItems as borrowed_copies' => $borrowedInPeriod], 'quantity')
            ->withCasts(['borrowed_copies' => 'integer'])
            ->orderByDesc('borrowed_copies')
            ->limit(10)
            ->get();

        return response()->json([
            'from' => $validated['from'],
            'to' => $validated['to'],
            'books' => $books,
        ]);
    }

    private function period(array $validated): array
    {
        return [
            Carbon::parse($validated['from'])->startOfDay(),
            Carbon::parse($validated['to'])->endOfDay(),
        ];
    }
}