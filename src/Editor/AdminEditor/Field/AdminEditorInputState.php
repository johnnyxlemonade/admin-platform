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

namespace Lemonade\Admin\Editor\AdminEditor\Field;

/**
 * Holds flags and HTML attributes shared by actual form inputs
 */
final readonly class AdminEditorInputState
{
    /**
     * Sets input flags and attributes
     *
     * @param array<string, scalar|bool|null> $attributes
     */
    public function __construct(
        private bool $required = false,
        private bool $readonly = false,
        private bool $disabled = false,
        private array $attributes = [],
    ) {}

    /**
     * Determine whether the input is required
     */
    public function required(): bool
    {
        return $this->required;
    }

    /**
     * Determine whether the input is read-only
     */
    public function readonly(): bool
    {
        return $this->readonly;
    }

    /**
     * Determine whether the input is disabled
     */
    public function disabled(): bool
    {
        return $this->disabled;
    }

    /**
     * Returns the input's own HTML attributes
     *
     * @return array<string, scalar|bool|null>
     */
    public function attributes(): array
    {
        return $this->attributes;
    }

    /**
     * Creates a state with a new required flag
     */
    public function withRequired(bool $required): self
    {
        return new self($required, $this->readonly, $this->disabled, $this->attributes);
    }

    /**
     * Creates a state with a new readonly flag
     */
    public function withReadonly(bool $readonly): self
    {
        return new self($this->required, $readonly, $this->disabled, $this->attributes);
    }

    /**
     * Creates a state with a new disabled flag
     */
    public function withDisabled(bool $disabled): self
    {
        return new self($this->required, $this->readonly, $disabled, $this->attributes);
    }

    /**
     * Creates a state with new HTML attributes
     *
     * @param array<string, scalar|bool|null> $attributes
     */
    public function withAttributes(array $attributes): self
    {
        return new self($this->required, $this->readonly, $this->disabled, $attributes);
    }
}
