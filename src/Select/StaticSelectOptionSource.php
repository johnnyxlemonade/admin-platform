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

namespace Lemonade\Admin\Select;

use InvalidArgumentException;

/**
 * Provides pre-defined and unique selection options
 */
final readonly class StaticSelectOptionSource
{
    /**
     * Verifies the list of options with unique values
     *
     * @param list<SelectOptionDefinition> $options
     */
    public function __construct(private array $options)
    {
        if (!array_is_list($options)) {
            throw new InvalidArgumentException('Static select options must be a list.');
        }

        $values = [];
        foreach ($options as $option) {
            if (!$option instanceof SelectOptionDefinition) {
                throw new InvalidArgumentException('Static select options must contain SelectOptionDefinition instances.');
            }

            if (isset($values[$option->value()])) {
                throw new InvalidArgumentException('Static select option values must be unique.');
            }

            $values[$option->value()] = true;
        }
    }

    /**
     * Returns the declared options in the specified order
     *
     * @return list<SelectOptionDefinition>
     */
    public function options(): array
    {
        return $this->options;
    }

    /**
     * Returns all values of all declared options
     *
     * @return list<string>
     */
    public function values(): array
    {
        return array_map(static fn(SelectOptionDefinition $option): string => $option->value(), $this->options);
    }
}
