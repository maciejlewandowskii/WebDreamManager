<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Infrastructure;

use App\Domain\System\Repository\SystemSettingRepositoryInterface;

final readonly class SystemSettingValues
{
    public function __construct(private SystemSettingRepositoryInterface $settings)
    {
    }

    public function get(string $key): ?string
    {
        $stored = $this->settings->get($key);
        $env    = $_ENV[$key] ?? null;
        $value  = $stored ?? (is_string($env) ? $env : null);

        return $value !== null && trim($value) !== '' ? trim($value) : null;
    }
}
