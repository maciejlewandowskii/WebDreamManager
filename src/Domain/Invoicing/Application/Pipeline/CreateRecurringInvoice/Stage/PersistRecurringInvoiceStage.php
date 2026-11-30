<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application\Pipeline\CreateRecurringInvoice\Stage;

use App\Infrastructure\Pipeline\AbstractPersistStage;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.recurring_invoice.create', attributes: ['priority' => 100])]
final class PersistRecurringInvoiceStage extends AbstractPersistStage {}
