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

namespace Lemonade\Admin\System\Languages\Models;

/**
 * Represents the immutable detail of the system language for the editor and service
 */
final readonly class LanguageRecord
{
    public function __construct(
        private int $id,
        private string $code,
        private string $name,
        private bool $enabled,
        private bool $default,
        private int $sortOrder,
    ) {}

    /**
     * Converts a database row into a typed detailed record
     *
     * @param array<string, mixed> $row
     */
    public static function fromRow(array $row): self
    {
        return new self(
            id: (int) $row['id'],
            code: (string) $row['code'],
            name: (string) $row['name'],
            enabled: (int) $row['enabled'] === 1,
            default: (int) $row['is_default'] === 1,
            sortOrder: (int) $row['sort_order'],
        );
    }

    public function id(): int
    {
        return $this->id;
    }

    public function code(): string
    {
        return $this->code;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function enabled(): bool
    {
        return $this->enabled;
    }

    public function isDefault(): bool
    {
        return $this->default;
    }

    public function sortOrder(): int
    {
        return $this->sortOrder;
    }
}
