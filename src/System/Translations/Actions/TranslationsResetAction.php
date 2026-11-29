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

namespace Lemonade\Admin\System\Translations\Actions;

use Lemonade\Admin\Action\Contract\ModuleActionHandlerInterface;
use Lemonade\Admin\Action\Contract\ModuleActionLockBypassPolicyInterface;
use Lemonade\Admin\Action\Exception\ModuleActionException;
use Lemonade\Admin\Action\ModuleActionResult;
use Lemonade\Admin\Http\AdminErrorCode;
use Lemonade\Admin\Identity\LocalActorRequiredException;
use Lemonade\Admin\Localization\TranslationOverrideService;
use Lemonade\Admin\System\Translations\TranslationsCatalog;
use Lemonade\Framework\Http\HttpStatus as HttpStatusCode;

/**
 * Removes the override and returns the runtime resolution to the package source
 */
final readonly class TranslationsResetAction implements ModuleActionHandlerInterface, ModuleActionLockBypassPolicyInterface
{
    /**
     * Sets the source identity and the single mutation service
     */
    public function __construct(
        private TranslationsCatalog $catalog,
        private TranslationOverrideService $overrides,
    ) {}

    /**
     * Removes the override for a DataGrid row without a second persistence path
     *
     * @param array<string,mixed> $payload
     */
    public function execute(?int $id, array $payload): ModuleActionResult
    {
        unset($payload);
        $translation = $id === null ? null : $this->catalog->find($id);
        if ($translation === null) {
            throw new ModuleActionException(HttpStatusCode::NOT_FOUND, AdminErrorCode::NOT_FOUND, 'Translation source key not found.');
        }
        try {
            $this->overrides->remove($translation['locale'], $translation['group'], $translation['key']);
        } catch (LocalActorRequiredException $exception) {
            throw new ModuleActionException(HttpStatusCode::FORBIDDEN, AdminErrorCode::LOCAL_ACTOR_REQUIRED, $exception->getMessage());
        } catch (\RuntimeException $exception) {
            return ModuleActionResult::invalid(['_form' => $exception->getMessage()]);
        }

        return ModuleActionResult::success('translations.actions.reset');
    }

    /**
     * Allows resetting from the grid, because the business entity's identity is not the editor's lock
     *
     * @param array<string,mixed> $payload
     */
    public function canBypassForeignLock(?int $id, array $payload): bool
    {
        unset($id, $payload);

        return true;
    }
}
