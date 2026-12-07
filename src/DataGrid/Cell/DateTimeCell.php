<?php

declare(strict_types=1);

/*
 * This file is part of the Lemonade Framework.
 *
 * (c) Jan Mudrak <honzamudrak@gmail.com>
 *
 * This source file is licensed under the Apache License, Version 2.0.
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Lemonade\Admin\DataGrid\Cell;

use DateTimeImmutable;

/**
 * Carries a raw date and its optional server-formatted display value
 */
final readonly class DateTimeCell implements DataGridCell
{
    /**
     * Creates a date cell value
     */
    public function __construct(
        private string $value,
        private ?string $displayValue = null,
    ) {}

    /**
     * Formats one database datetime without changing its timezone
     */
    public static function fromDatabase(
        mixed $value,
        ?string $locale,
        bool $includeSeconds = true,
    ): self {
        $rawValue = trim((string) $value);
        if ($rawValue === '') {
            return new self(value: '', displayValue: '—');
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $rawValue);
        if ($date === false) {
            return new self(value: $rawValue, displayValue: $rawValue);
        }

        $format = match ($locale) {
            'en' => $includeSeconds ? 'M j, Y H:i:s' : 'M j, Y H:i',
            default => $includeSeconds ? 'd. m. Y H:i:s' : 'd. m. Y H:i',
        };

        return new self(value: $rawValue, displayValue: $date->format($format));
    }

    /**
     * Returns the date value of the cell
     */
    public function value(): string
    {
        return $this->value;
    }

    /**
     * Returns null when the client should format the raw value
     */
    public function displayValue(): ?string
    {
        return $this->displayValue;
    }
}
