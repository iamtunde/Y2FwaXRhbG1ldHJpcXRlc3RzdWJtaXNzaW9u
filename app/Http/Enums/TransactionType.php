<?php

namespace App\Http\Enums;

enum TransactionType: string {
    case CREDIT = 'credit';
    case DEBIT = 'debit';
}