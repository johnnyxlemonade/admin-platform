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

namespace Lemonade\Admin\System\Translations\Editor;

use Lemonade\Admin\Editor\Contract\EditorProviderInterface;
use Lemonade\Admin\Editor\EditorDefinition;
use Lemonade\Admin\Editor\EditorFieldDefinition;
use Lemonade\Admin\Editor\EditorSaveResult;
use Lemonade\Admin\Editor\Exception\EditorCapabilityException;
use Lemonade\Admin\Editor\Exception\EditorEntityNotFoundException;
use Lemonade\Admin\Editor\Exception\EditorValidationException;
use Lemonade\Admin\Http\AdminErrorCode;
use Lemonade\Admin\Identity\LocalActorRequiredException;
use Lemonade\Admin\Localization\TranslationOverrideService;
use Lemonade\Admin\System\Translations\TranslationsCatalog;
use Lemonade\Framework\Http\HttpStatus as HttpStatusCode;
use Lemonade\Framework\Validation\ValidationSchema;

/**
 * Transmits the editor's saved translation to the canonical translation override service
 */
final readonly class TranslationsEditor implements EditorProviderInterface
{
    /**
     * Sets the directory for read-only access and the service for a single write path
     */
    public function __construct(
        private TranslationsCatalog $catalog,
        private TranslationOverrideService $overrides,
    ) {}

    /**
     * Declares an editable override text field next to the read-only source identity
     */
    public function editorDefinition(): EditorDefinition
    {
        return new EditorDefinition(
            loadPermission: 'system.translations.edit',
            savePermission: 'system.translations.edit',
            createPermission: 'system.translations.edit',
            fields: [
                new EditorFieldDefinition('locale', 'text', true, null),
                new EditorFieldDefinition('owner', 'text', true, null),
                new EditorFieldDefinition('group', 'text', true, null),
                new EditorFieldDefinition('key', 'text', true, null),
                new EditorFieldDefinition('source', 'textarea', true, null),
                new EditorFieldDefinition('effective', 'textarea', true, null),
                new EditorFieldDefinition('value', 'textarea', false, null),
            ],
        );
    }

    /**
     * Loads the current source and effective value based on the presentation identifier
     *
     * @return array{translation:array{id:int,locale:string,owner:string,group:string,key:string,source:string,effective:string,overrideValue:string|null,overridden:bool,missingSource:bool}}
     */
    public function updateData(int $id): array
    {
        $translation = $this->catalog->find($id);
        if ($translation === null) {
            throw new EditorEntityNotFoundException('Translation source key not found.');
        }

        return ['translation' => $translation];
    }

    /**
     * Rejects unsupported create flows because translations are not generated in the Admin application
     *
     * @return array<never,never>
     */
    public function createData(): array
    {
        return [];
    }

    /**
     * Allows an empty value to be explicitly overridden
     */
    public function updateValidationSchema(int $id): ValidationSchema
    {
        unset($id);

        return ValidationSchema::create()->field('value', 'Override')->end();
    }

    /**
     * Rejects the creation of the validation schema because the module does not modify the source directory
     */
    public function createValidationSchema(): ValidationSchema
    {
        return ValidationSchema::create();
    }

    /**
     * Saves the override via a service and re-derives the identity from the current source directory
     *
     * @param array<string,mixed> $data
     */
    public function update(int $id, array $data): EditorSaveResult
    {
        $translation = $this->catalog->find($id);
        if ($translation === null) {
            throw new EditorEntityNotFoundException('Translation source key not found.');
        }
        try {
            $this->overrides->set(
                $translation['locale'],
                $translation['group'],
                $translation['key'],
                (string) ($data['value'] ?? ''),
            );
        } catch (LocalActorRequiredException $exception) {
            throw new EditorCapabilityException(
                HttpStatusCode::FORBIDDEN,
                AdminErrorCode::LOCAL_ACTOR_REQUIRED,
                $exception->getMessage(),
            );
        } catch (\RuntimeException $exception) {
            throw new EditorValidationException($exception->getMessage(), previous: $exception);
        }

        return new EditorSaveResult([], 'translations.editor.saved');
    }

    /**
     * Rejects the creation, because the source values remain read-only
     *
     * @param array<string,mixed> $data
     */
    public function create(array $data): EditorSaveResult
    {
        unset($data);
        throw new EditorValidationException('translations.validation.create_not_supported');
    }
}
