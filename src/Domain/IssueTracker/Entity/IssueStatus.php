<?php

declare(strict_types=1);

namespace App\Domain\IssueTracker\Entity;

enum IssueStatus: string
{
    case Open       = 'open';
    case InProgress = 'in_progress';
    case Resolved   = 'resolved';
    case Closed     = 'closed';
    case Cancelled  = 'cancelled';
    case Unknown    = 'unknown';

    public function label(): string
    {
        return match ($this) {
            self::Open       => 'Open',
            self::InProgress => 'In Progress',
            self::Resolved   => 'Resolved',
            self::Closed     => 'Closed',
            self::Cancelled  => 'Cancelled',
            self::Unknown    => 'Removed from tracker',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Open       => 'success',
            self::InProgress => 'info',
            self::Resolved   => 'primary',
            self::Closed     => 'secondary',
            self::Cancelled  => 'default',
            self::Unknown    => 'warning',
        };
    }

    public function isOpen(): bool
    {
        return $this === self::Open || $this === self::InProgress;
    }

    /** @return self[] */
    public static function openCases(): array
    {
        return [self::Open, self::InProgress];
    }

    /** @return self[] */
    public static function closedCases(): array
    {
        return [self::Resolved, self::Closed, self::Cancelled];
    }
}
