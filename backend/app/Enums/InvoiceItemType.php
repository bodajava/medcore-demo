<?php

declare(strict_types=1);

namespace App\Enums;

enum InvoiceItemType: string
{
    case Consultation = 'consultation';
    case Procedure = 'procedure';
    case Medication = 'medication';
    case LabTest = 'lab_test';
    case Imaging = 'imaging';
    case Room = 'room';
    case Other = 'other';
}
