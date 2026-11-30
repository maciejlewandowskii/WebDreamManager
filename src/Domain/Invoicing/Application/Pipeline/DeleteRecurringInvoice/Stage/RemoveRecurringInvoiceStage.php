<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application\Pipeline\DeleteRecurringInvoice\Stage;

use App\Infrastructure\Pipeline\AbstractRemoveStage;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.recurring_invoice.delete', attributes: ['priority' => 100])]
final class RemoveRecurringInvoiceStage extends AbstractRemoveStage {}
