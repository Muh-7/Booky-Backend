<?php

namespace App\Console\Commands;

use App\Enums\BorrowStatus;
use App\Models\BorrowRequestItem;
use App\Notifications\ReturnReminderNotification;
use Illuminate\Console\Command;

class SendReturnReminders extends Command
{
    protected $signature = 'reminders:send';

    protected $description = 'Remind borrowers of the days left to return their books';

    public function handle(): int
    {
        $items = BorrowRequestItem::with(['book', 'borrowRequest.user'])
            ->whereNull('returned_at')
            ->whereDate('due_date', '<=', today()->addDays(3))
            ->whereHas('borrowRequest', fn ($query) => $query->where('status', BorrowStatus::Received))
            ->get();

        $sent = 0;

        foreach ($items as $item) {
            $user = $item->borrowRequest->user;

            $alreadySent = $user->notifications()
                ->where('type', ReturnReminderNotification::class)
                ->where('data->item_id', $item->id)
                ->whereDate('created_at', today())
                ->exists();

            if ($alreadySent) {
                continue;
            }

            $daysLeft = (int) today()->diffInDays($item->due_date, false);
            $user->notify(new ReturnReminderNotification($item, $daysLeft));
            $sent++;
        }

        $this->info("Sent {$sent} reminders.");

        return self::SUCCESS;
    }
}