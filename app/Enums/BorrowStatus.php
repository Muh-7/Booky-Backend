<?php

namespace App\Enums;

enum BorrowStatus: string
{
    case Preparing = 'preparing';
    case Sent = 'sent';
    case Received = 'received';
}