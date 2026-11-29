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

use Lemonade\Admin\Editor\Contract\EditorProviderInterface;
use Lemonade\Admin\Editor\EditorDefinition;
use Lemonade\Admin\Editor\EditorFieldDefinition;
use Lemonade\Admin\Editor\EditorSaveResult;
use Lemonade\Admin\Editor\Exception\EditorCapabilityException;
use Lemonade\Admin\Editor\Exception\EditorEntityNotFoundException;
use Lemonade\Admin\Editor\Exception\EditorValidationException;
use Lemonade\Admin\Http\AdminErrorCode;
use Lemonade\Admin\Identity\LocalActorRequiredException;
use Lemonade\Admin\System\Languages\Models\LanguageRecord;
use Lemonade\Admin\System\Languages\Services\LanguageService;
use Lemonade\Framework\Http\HttpStatus as HttpStatusCode;
use Lemonade\Framework\Validation\ValidationSchema;

/**
 * Connects the editor's transport layer with the create and update responsibilities of the service
 */
final readonly class LanguagesEditor implements EditorProviderInterface
{
    /**
     * Configures the service for mutations and the input validation schema
     */
    public function __construct(
        private LanguageService $languages,
        private LanguagesEditorValidationSchema $validation,
    ) {}

    /**
     * Declares editor permissions and read-only status outside of individual actions
     */
    public function editorDefinition(): EditorDefinition
    {
        return new EditorDefinition(
            loadPermission: 'system.languages.edit',
            savePermission: 'system.languages.edit',
            createPermission: 'system.languages.create',
            fields: [
                new EditorFieldDefinition(name: 'code', type: 'text', readOnly: false, permission: null),
                new EditorFieldDefinition(name: 'name', type: 'text', readOnly: false, permission: null),
                new EditorFieldDefinition(name: 'enabled', type: 'boolean', readOnly: true, permission: null),
                new EditorFieldDefinition(name: 'sort_order', type: 'number', readOnly: false, permission: null),
            ],
        );
    }

    /**
     * Loads an existing record for editing and maps any missing fields to an editor error
     *
     * @return array{language:LanguageRecord}
     */
    public function updateData(int $id): array
    {
        try {
            return ['language' => $this->languages->detail($id)];
        } catch (\RuntimeException $exception) {
            throw new EditorEntityNotFoundException($exception->getMessage(), previous: $exception);
        }
    }

    /**
     * Provides an empty draft for creating an editor
     *
     * @return array{language:LanguageEditorDraft}
     */
    public function createData(): array
    {
        return ['language' => new LanguageEditorDraft()];
    }

    /**
     * Uses a schema without code because the update business key does not change
     */
    public function updateValidationSchema(int $id): ValidationSchema
    {
        return $this->validation->forUpdate();
    }

    /**
     * Uses the schema, including the required business key "code"
     */
    public function createValidationSchema(): ValidationSchema
    {
        return $this->validation->forCreate();
    }

    /**
     * Stores only editable data without modifying the code or status
     *
     * @param array<string,mixed> $data
     */
    public function update(int $id, array $data): EditorSaveResult
    {
        try {
            $this->languages->update(
                $id,
                trim((string) $data['name']),
                (int) $data['sort_order'],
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

        return new EditorSaveResult([], 'languages.editor.saved');
    }

    /**
     * Creates the language in an inactive state, with its status being modified through a separate action
     *
     * @param array<string,mixed> $data
     */
    public function create(array $data): EditorSaveResult
    {
        try {
            $languageId = $this->languages->create(
                trim((string) $data['code']),
                trim((string) $data['name']),
                false,
                (int) $data['sort_order'],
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

        return new EditorSaveResult(['id' => $languageId], 'languages.editor.created');
    }
}
