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
 * Describes the value and label of a selection option
 */
final readonly class SelectOptionDefinition
{
    /**
     * Sets a non-empty value and label for the option
     */
    public function __construct(private string $value, private string $label)
    {
        if (trim($value) === '') {
            throw new InvalidArgumentException('Select option value must not be empty.');
        }

        if (trim($label) === '') {
            throw new InvalidArgumentException('Select option label must not be empty.');
        }
    }

    /**
     * Returns the value sent for the selected option
     */
    public function value(): string
    {
        return $this->value;
    }

    /**
     * Returns the label displayed to the user in the selection
     */
    public function label(): string
    {
        return $this->label;
    }

    /**
     * Converts the selection into a data format suitable for the client
     *
     * @return array{value:string,label:string}
     */
    public function toArray(): array
    {
        return ['value' => $this->value, 'label' => $this->label];
    }
}
