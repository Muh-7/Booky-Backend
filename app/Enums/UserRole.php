<?php

namespace App\Enums;

enum UserRole: string
{
    case Borrower = 'borrower';
    case Owner = 'owner';
}