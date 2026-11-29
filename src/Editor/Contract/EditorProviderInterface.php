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

namespace Lemonade\Admin\Editor\Contract;

use Lemonade\Admin\Editor\EditorDefinition;
use Lemonade\Admin\Editor\EditorSaveResult;
use Lemonade\Framework\Validation\ValidationSchema;

/**
 * Defines the module contract for loading, validating and saving editor data
 */
interface EditorProviderInterface
{
    /**
     * Returns an array of supported permissions for the editor
     */
    public function editorDefinition(): EditorDefinition;

    /**
     * Loads the data for an existing record to be edited
     *
     * @return array<string, mixed>
     */
    public function updateData(int $id): array;

    /**
     * Returns default data for creating new records
     *
     * @return array<string, mixed>
     */
    public function createData(): array;

    /**
     * Returns the validation schema for creating new records
     */
    public function createValidationSchema(): ValidationSchema;

    /**
     * Returns the validation schema for modifying existing records
     */
    public function updateValidationSchema(int $id): ValidationSchema;

    /**
     * Updates an existing record based on validated data
     *
     * @param array<string, mixed> $data
     */
    public function update(int $id, array $data): EditorSaveResult;

    /**
     * Creates a new record from validated data
     *
     * @param array<string, mixed> $data
     */
    public function create(array $data): EditorSaveResult;
}
