<?php

declare(strict_types=1);

namespace App\Domain\IssueTracker\Port;

use App\Domain\IssueTracker\Entity\TrackerType;
use RuntimeException;
use Throwable;

final class IssueTrackerException extends RuntimeException
{
    public static function notConfigured(TrackerType $type): self
    {
        return new self(sprintf('%s integration is not enabled or configured.', $type->label()));
    }

    public static function requestFailed(TrackerType $type, Throwable $previous): self
    {
        return new self(sprintf('%s request failed: %s', $type->label(), $previous->getMessage()), 0, $previous);
    }

    public static function invalidResource(TrackerType $type, string $resource): self
    {
        return new self(sprintf('%s resource "%s" could not be resolved.', $type->label(), $resource));
    }
}
