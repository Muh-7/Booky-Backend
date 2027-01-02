<?php

namespace App\Notifications;

use App\Models\BorrowRequestItem;
use Illuminate\Notifications\Notification;

class ReturnReminderNotification extends Notification
{
    public function __construct(private BorrowRequestItem $item, private int $daysLeft)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'return_reminder',
            'borrow_request_id' => $this->item->borrow_request_id,
            'item_id' => $this->item->id,
            'book_title' => $this->item->book->title,
            'due_date' => $this->item->due_date->format('Y-m-d'),
            'days_left' => $this->daysLeft,
        ];
    }
}