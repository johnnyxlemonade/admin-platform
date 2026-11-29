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
use Lemonade\Admin\Action\Exception\ModuleActionException;
use Lemonade\Admin\Action\ModuleActionResult;
use Lemonade\Admin\Http\AdminErrorCode;
use Lemonade\Admin\Identity\LocalActorRequiredException;
use Lemonade\Admin\Localization\TranslationOverrideService;
use Lemonade\Admin\System\Translations\TranslationsCatalog;
use Lemonade\Framework\Http\HttpStatus as HttpStatusCode;
use RuntimeException;

/**
 * Restores selected source translations by removing their existing override values
 */
final readonly class TranslationsBulkResetAction implements ModuleActionHandlerInterface
{
    private const int MAXIMUM_BATCH_SIZE = 100;

    /**
     * Sets the source directory and canonical service for auditing the deletion of values
     */
    public function __construct(
        private TranslationsCatalog $catalog,
        private TranslationOverrideService $overrides,
    ) {}

    /**
     * Verifies the selection and restores only the identities with the currently stored override
     *
     * @param array<string,mixed> $payload
     */
    public function execute(?int $id, array $payload): ModuleActionResult
    {
        unset($id);

        try {
            $ids = $this->ids($payload);
            $translations = $this->catalog->findMany($ids);
            if (count($translations) !== count($ids)) {
                return ModuleActionResult::invalid(['_form' => 'translations.validation.bulk_ids_invalid']);
            }
            $this->overrides->removeMany(array_values(array_map(
                static fn(array $translation): array => [
                    'locale' => $translation['locale'],
                    'group' => $translation['group'],
                    'key' => $translation['key'],
                ],
                $translations,
            )));
        } catch (LocalActorRequiredException $exception) {
            throw new ModuleActionException(HttpStatusCode::FORBIDDEN, AdminErrorCode::LOCAL_ACTOR_REQUIRED, $exception->getMessage());
        } catch (RuntimeException $exception) {
            return ModuleActionResult::invalid(['_form' => $exception->getMessage()]);
        }

        return ModuleActionResult::success('translations.actions.bulk_reset');
    }

    /**
     * Normalizes a unique and limited selection from the DataGrid
     *
     * @param array<string,mixed> $payload
     * @return list<int>
     */
    private function ids(array $payload): array
    {
        $ids = $payload['ids'] ?? null;
        if (!is_array($ids) || $ids === [] || count($ids) > self::MAXIMUM_BATCH_SIZE) {
            throw new RuntimeException('translations.validation.bulk_ids_invalid');
        }
        foreach ($ids as $selectedId) {
            if (!is_int($selectedId) || $selectedId < 1) {
                throw new RuntimeException('translations.validation.bulk_ids_invalid');
            }
        }
        if (count(array_unique($ids, SORT_REGULAR)) !== count($ids)) {
            throw new RuntimeException('translations.validation.bulk_ids_invalid');
        }

        return array_values($ids);
    }
}
