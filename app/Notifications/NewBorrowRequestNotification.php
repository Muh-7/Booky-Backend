<?php

namespace App\Notifications;

use App\Models\BorrowRequest;
use Illuminate\Notifications\Notification;

class NewBorrowRequestNotification extends Notification
{
    public function __construct(private BorrowRequest $borrowRequest)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'new_borrow_request',
            'borrow_request_id' => $this->borrowRequest->id,
            'borrower_name' => $this->borrowRequest->user->name,
        ];
    }
}