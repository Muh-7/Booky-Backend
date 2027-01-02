<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Attributes\Fillable;
#[Fillable(['book_id', 'quantity', 'due_date', 'price_at_request'])]
class BorrowRequestItem extends Model
{
    public function borrowRequest(): BelongsTo
    {
        return $this->belongsTo(BorrowRequest::class);
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    protected function casts(): array
    {
    return [
        'due_date' => 'date:Y-m-d',
        'returned_at' => 'datetime',
        'price_at_request' => 'decimal:2',
    ];
    }
    
}
