<?php

namespace App\Models;

use App\Enums\BorrowStatus; 
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Attributes\Fillable;

#[Fillable(['payment_method', 'delivery_address'])]
class BorrowRequest extends Model
{
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    
    public function items(): HasMany
    {
        return $this->hasMany(BorrowRequestItem::class);
    }


    protected function casts(): array
    {
    return [
        'status' => BorrowStatus::class,
        'payment_status' => PaymentStatus::class,
    ];
    }

}
