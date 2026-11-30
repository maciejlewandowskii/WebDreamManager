<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application\Pipeline\ChangeRecurringInvoiceStatus\Stage;

use App\Infrastructure\Pipeline\AbstractPersistStage;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.recurring_invoice.change_status', attributes: ['priority' => 100])]
final class PersistRecurringInvoiceStatusStage extends AbstractPersistStage {}
