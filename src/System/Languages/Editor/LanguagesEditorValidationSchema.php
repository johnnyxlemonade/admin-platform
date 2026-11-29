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

namespace Lemonade\Admin\System\Languages\Editor;

use Lemonade\Framework\Localization\TranslatorInterface;
use Lemonade\Framework\Validation\ValidationSchema;

/**
 * Implements input validation for the language editor's create and update functionality
 */
final readonly class LanguagesEditorValidationSchema
{
    public function __construct(private readonly TranslatorInterface $translator) {}

    /**
     * Requires code only during the creation of a new language
     */
    public function forCreate(): ValidationSchema
    {
        return $this->schema(true);
    }

    /**
     * Validates only the data that an update operation can modify
     */
    public function forUpdate(): ValidationSchema
    {
        return $this->schema(false);
    }

    /**
     * Adds code rules only to the create schema
     */
    private function schema(bool $create): ValidationSchema
    {
        $schema = ValidationSchema::create();
        if ($create) {
            $schema->field('code', $this->translator->get('languages.fields.code'))
                ->required($this->translator->get('languages.validation.code_required'))
                ->maxLength(10, $this->translator->get('languages.validation.code_max_length'));
        }

        return $schema
            ->field('name', $this->translator->get('languages.fields.name'))
                ->required($this->translator->get('languages.validation.name_required'))
                ->maxLength(100, $this->translator->get('languages.validation.name_max_length'))
            ->field('sort_order', $this->translator->get('languages.fields.sort_order'))
                ->required($this->translator->get('languages.validation.sort_order_required'))
                ->integer($this->translator->get('languages.validation.sort_order_invalid'))
            ->end();
    }
}
