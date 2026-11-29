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
 * Defines a hidden transport value without presentation capabilities
 */
final readonly class HiddenField extends AdminEditorFieldDefinition
{
    /**
     * Sets the configuration for the hidden input field
     *
     * @param array<string, scalar|bool|null> $attributes
     */
    private function __construct(AdminEditorFieldCommon $common, private array $attributes)
    {
        parent::__construct($common);
    }

    /**
     * Creates a hidden field from a factory facade
     */
    public static function create(string $name): self
    {
        return new self(AdminEditorFieldCommon::create($name), []);
    }

    /**
     * Returns its own HTML attributes
     *
     * @return array<string, scalar|bool|null>
     */
    public function inputAttributes(): array
    {
        return $this->attributes;
    }

    /**
     * Replaces own HTML attributes
     *
     * @param array<string, scalar|bool|null> $attributes
     */
    public function attributes(array $attributes): self
    {
        return new self($this->common(), $attributes);
    }

    /**
     * Creates a field with new common data
     */
    protected function withCommon(AdminEditorFieldCommon $common): static
    {
        return new self($common, $this->attributes);
    }
}
