<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Entity;

enum RecurringInvoiceAction: string
{
    case Pause = 'pause';
    case Resume = 'resume';
    case End = 'end';
}
