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
 * Definuje modulovy kontrakt pro nacitani, validaci a ukladani dat editoru
 */
interface EditorProviderInterface
{
    /**
     * Vrati pole a opravneni podporovana editorem
     */
    public function editorDefinition(): EditorDefinition;

    /**
     * Nacte data existujiciho zaznamu pro jeho upravu
     *
     * @return array<string, mixed>
     */
    public function updateData(int $id): array;

    /**
     * Vrati vychozi data pro vytvoreni noveho zaznamu
     *
     * @return array<string, mixed>
     */
    public function createData(): array;

    /**
     * Vrati validacni schema pro vytvoreni noveho zaznamu
     */
    public function createValidationSchema(): ValidationSchema;

    /**
     * Vrati validacni schema pro upravu existujiciho zaznamu
     */
    public function updateValidationSchema(int $id): ValidationSchema;

    /**
     * Upravi existujici zaznam podle validovanych dat
     *
     * @param array<string, mixed> $data
     */
    public function update(int $id, array $data): EditorSaveResult;

    /**
     * Vytvori novy zaznam z validovanych dat
     *
     * @param array<string, mixed> $data
     */
    public function create(array $data): EditorSaveResult;
}
