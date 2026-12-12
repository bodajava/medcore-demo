<?php

declare(strict_types=1);

namespace App\Enums;

enum PaymentMethod: string
{
    case Cash = 'cash';
    case Card = 'card';
    case Insurance = 'insurance';
    case BankTransfer = 'bank_transfer';
    case Installment = 'installment';
    case Other = 'other';
}
