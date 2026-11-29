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

namespace Lemonade\Admin\System\Notifications;

/**
 * Carries a verified selection of management records for a single export request
 */
final readonly class NotificationsExportSelection
{
    private const int MAXIMUM_SIZE = 100;

    /**
     * @param list<int> $ids
     */
    private function __construct(
        private array $ids,
    ) {}

    /**
     * Accepts only a non-empty list of positive integer IDs, with no duplicates
     */
    public static function fromInput(mixed $input): ?self
    {
        if (!is_array($input) || $input === [] || count($input) > self::MAXIMUM_SIZE) {
            return null;
        }

        $ids = [];
        foreach ($input as $id) {
            if (!is_string($id) || !ctype_digit($id) || (int) $id < 1) {
                return null;
            }
            $ids[] = (int) $id;
        }

        if (count(array_unique($ids, SORT_REGULAR)) !== count($ids)) {
            return null;
        }

        return new self($ids);
    }

    /**
     * Provides unique IDs in the form order
     *
     * @return list<int>
     */
    public function ids(): array
    {
        return $this->ids;
    }
}
