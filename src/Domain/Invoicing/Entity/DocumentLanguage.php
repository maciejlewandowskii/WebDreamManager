<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Entity;

use App\Domain\Invoicing\ValueObject\EnumValues;
enum DocumentLanguage: string
{
    use EnumValues;

    case Polish    = 'pl';
    case English   = 'en';
    case Bilingual = 'pl_en';

    public function labelKey(): string
    {
        return 'invoice.language.' . $this->value;
    }

    /** @return list<string> */
    public function locales(): array
    {
        return match ($this) {
            self::Polish    => ['pl'],
            self::English   => ['en'],
            self::Bilingual => ['pl', 'en'],
        };
    }
}
