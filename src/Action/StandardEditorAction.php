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

namespace Lemonade\Admin\Action;

use Lemonade\Admin\Action\Contract\ModuleActionHandlerInterface;
use Lemonade\Admin\Action\Exception\ModuleActionException;
use Lemonade\Admin\Editor\EditorDispatcher;
use Lemonade\Admin\Editor\EditorSaveOutcome;
use Lemonade\Admin\Editor\Exception\EditorCapabilityException;
use Lemonade\Admin\Editor\Exception\EditorEntityNotFoundException;
use Lemonade\Admin\Editor\Exception\EditorValidationException;
use Lemonade\Admin\Editor\Lock\EditorLockException;
use Lemonade\Admin\Http\AdminErrorCode;
use Lemonade\Admin\Identity\LocalActorRequiredException;
use Lemonade\Framework\Http\HttpStatus as HttpStatusCode;
use RuntimeException;

/**
 * Creates and saves records via the editor
 */
final readonly class StandardEditorAction implements ModuleActionHandlerInterface
{
    /**
     * Sets the editor and the action execution mode
     */
    private function __construct(
        private EditorDispatcher $editors,
        private string $module,
        private bool $creating,
    ) {}

    /**
     * Creates an action to create new records
     */
    public static function create(EditorDispatcher $editors, string $module): self
    {
        return new self($editors, $module, true);
    }

    /**
     * Creates an action to save existing records
     */
    public static function save(EditorDispatcher $editors, string $module): self
    {
        return new self($editors, $module, false);
    }

    /**
     * Performs the creation or saving operation based on the configured mode
     *
     * @param array<string, mixed> $payload
     */
    public function execute(?int $id, array $payload): ModuleActionResult
    {
        if ($this->creating) {
            return $this->executeCreate($id, $payload);
        }

        return $this->executeSave($id, $payload);
    }

    /**
     * Creates a record and converts the result of the editor to the result of the action
     *
     * @param array<string, mixed> $payload
     */
    private function executeCreate(?int $id, array $payload): ModuleActionResult
    {
        if ($id !== null) {
            throw new ModuleActionException(
                HttpStatusCode::NOT_FOUND,
                AdminErrorCode::UNSUPPORTED_ACTION,
                'This action does not accept an entity ID.',
            );
        }

        try {
            $outcome = $this->editors->create($this->module, $payload);
        } catch (EditorCapabilityException $exception) {
            throw new ModuleActionException(
                $exception->statusCode(),
                $exception->error(),
                $exception->getMessage(),
            );
        } catch (EditorValidationException $exception) {
            return ModuleActionResult::invalid(['_form' => $exception->messageKey()]);
        } catch (LocalActorRequiredException $exception) {
            throw new ModuleActionException(
                HttpStatusCode::FORBIDDEN,
                AdminErrorCode::LOCAL_ACTOR_REQUIRED,
                $exception->getMessage(),
            );
        }

        return $this->result($outcome);
    }

    /**
     * Saves the record and converts the editor's result into the action's result
     *
     * @param array<string, mixed> $payload
     */
    private function executeSave(?int $id, array $payload): ModuleActionResult
    {
        if ($id === null) {
            throw new RuntimeException('An entity ID is required.');
        }

        try {
            $outcome = $this->editors->update($this->module, $id, $payload);
        } catch (EditorCapabilityException $exception) {
            throw new ModuleActionException(
                $exception->statusCode(),
                $exception->error(),
                $exception->getMessage(),
            );
        } catch (EditorEntityNotFoundException $exception) {
            throw new ModuleActionException(
                HttpStatusCode::NOT_FOUND,
                AdminErrorCode::NOT_FOUND,
                $exception->getMessage(),
            );
        } catch (EditorLockException $exception) {
            throw new ModuleActionException(
                HttpStatusCode::CONFLICT,
                AdminErrorCode::LOCK_CONFLICT,
                $exception->getMessage(),
            );
        } catch (EditorValidationException $exception) {
            return ModuleActionResult::invalid(['_form' => $exception->messageKey()]);
        } catch (LocalActorRequiredException $exception) {
            throw new ModuleActionException(
                HttpStatusCode::FORBIDDEN,
                AdminErrorCode::LOCAL_ACTOR_REQUIRED,
                $exception->getMessage(),
            );
        }

        return $this->result($outcome);
    }

    /**
     * Converts the result of the editor save operation to the action result
     */
    private function result(EditorSaveOutcome $outcome): ModuleActionResult
    {
        if (!$outcome->isSaved()) {
            return ModuleActionResult::invalid($outcome->validation()->errors(), $outcome->input());
        }

        return ModuleActionResult::success($outcome->result()->messageKey(), $outcome->result()->data());
    }
}
