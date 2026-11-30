<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application\Pipeline\UpdateRecurringInvoice\Stage;

use App\Infrastructure\Pipeline\AbstractPersistStage;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.recurring_invoice.update', attributes: ['priority' => 100])]
final class PersistUpdatedRecurringInvoiceStage extends AbstractPersistStage {}
