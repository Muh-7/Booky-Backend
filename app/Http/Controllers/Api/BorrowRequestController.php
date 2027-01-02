<?php

namespace App\Http\Controllers\Api;

use App\Enums\UserRole;
use App\Enums\BorrowStatus;
use App\Enums\PaymentStatus;
use Illuminate\Validation\Rule;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBorrowRequestRequest;
use App\Models\Book;
use App\Models\BorrowRequest;
use App\Models\BorrowRequestItem;
use App\Models\User;
use App\Notifications\NewBorrowRequestNotification;
use Illuminate\Support\Facades\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BorrowRequestController extends Controller
{
    public function store(StoreBorrowRequestRequest $request)
    {
        $validated = $request->validated();

        $borrowRequest = DB::transaction(function () use ($request, $validated) {
            $borrowRequest = $request->user()->borrowRequests()->create([
                'delivery_address' => $validated['delivery_address'],
                'payment_method' => $validated['payment_method'],
            ]);

            foreach ($validated['items'] as $index => $item) {
                $book = Book::findOrFail($item['book_id']);

                if ($item['quantity'] > $book->quantity) {
                    throw ValidationException::withMessages([
                        "items.{$index}.quantity" => "Only {$book->quantity} copies of this book are available.",
                    ]);
                }

                $borrowRequest->items()->create([
                    'book_id' => $book->id,
                    'quantity' => $item['quantity'],
                    'due_date' => $item['due_date'],
                    'price_at_request' => $book->price,
                ]);
            }

            return $borrowRequest;
        });
        
        $owners = User::where('role', UserRole::Owner)->get();
        Notification::send($owners, new NewBorrowRequestNotification($borrowRequest));

        return response()->json([
            'message' => __('Borrow request created successfully.'),
            'borrow_request' => $borrowRequest->refresh()->load('items.book'),
        ], 201);
    }

    
    
    public function index(Request $request)
    {
        $user = $request->user();

        return BorrowRequest::with(['user', 'items.book'])
            ->when($user->role === UserRole::Borrower, fn ($query) => $query->where('user_id', $user->id))
            ->latest()
            ->paginate(15);
    }


        public function updateStatus(Request $request, BorrowRequest $borrowRequest)
    {
        $validated = $request->validate([
            'status' => ['required', Rule::enum(BorrowStatus::class)],
        ]);

        $user = $request->user();
        $newStatus = BorrowStatus::from($validated['status']);

        if ($user->role === UserRole::Borrower) {
            abort_if($borrowRequest->user_id !== $user->id, 403, __('This request is not yours.'));
            abort_if($newStatus !== BorrowStatus::Received, 403, __('You can only confirm receiving the request.'));
        }

        $borrowRequest = DB::transaction(function () use ($borrowRequest, $newStatus) {
            $borrowRequest = BorrowRequest::with('items')->lockForUpdate()->findOrFail($borrowRequest->id);

            $nextStatus = match ($borrowRequest->status) {
                BorrowStatus::Preparing => BorrowStatus::Sent,
                BorrowStatus::Sent => BorrowStatus::Received,
                BorrowStatus::Received => null,
            };

            if ($newStatus !== $nextStatus) {
                throw ValidationException::withMessages([
                    'status' => "Cannot change status from {$borrowRequest->status->value} to {$newStatus->value}.",
                ]);
            }

            if ($newStatus === BorrowStatus::Sent) {
                foreach ($borrowRequest->items as $item) {
                    $updated = Book::whereKey($item->book_id)
                        ->where('quantity', '>=', $item->quantity)
                        ->decrement('quantity', $item->quantity);

                    if ($updated === 0) {
                        throw ValidationException::withMessages([
                            'status' => "Not enough copies of book {$item->book_id}.",
                        ]);
                    }
                }
            }

            $borrowRequest->status = $newStatus;
            $borrowRequest->save();

            return $borrowRequest;
        });

        return response()->json([
            'message' => __('Status updated successfully.'),
            'borrow_request' => $borrowRequest->load('items.book'),
        ]);
    }

    public function updatePayment(Request $request, BorrowRequest $borrowRequest)
    {
        $validated = $request->validate([
            'payment_status' => ['required', Rule::enum(PaymentStatus::class)],
        ]);

        $borrowRequest->payment_status = PaymentStatus::from($validated['payment_status']);
        $borrowRequest->save();

        return response()->json([
            'message' => __('Payment status updated successfully.'),
            'borrow_request' => $borrowRequest->load('items.book'),
        ]);
    }



    public function returnItem(BorrowRequestItem $item)
    {
        $item = DB::transaction(function () use ($item) {
            $item = BorrowRequestItem::with('borrowRequest')->lockForUpdate()->findOrFail($item->id);

            if ($item->borrowRequest->status !== BorrowStatus::Received) {
                throw ValidationException::withMessages(['item' => __('This book has not been received yet.')]);
            }

            if ($item->returned_at !== null) {
                throw ValidationException::withMessages(['item' => __('This book has already been returned.')]);
            }

            $item->returned_at = now();
            $item->save();

            Book::whereKey($item->book_id)->increment('quantity', $item->quantity);

            return $item;
        });

        return response()->json([
            'message' => __('Book returned successfully.'),
            'item' => $item->load('book'),
        ]);
    }

}