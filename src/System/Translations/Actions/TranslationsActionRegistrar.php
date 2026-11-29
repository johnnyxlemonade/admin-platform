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

use Lemonade\Admin\Action\ModuleActionDefinition;
use Lemonade\Admin\Action\ModuleActionRegistry;
use Lemonade\Admin\Action\Presentation\ConfirmationDefinition;

/**
 * Registers a save override and reset on the package source without further auditing
 */
final readonly class TranslationsActionRegistrar
{
    public const string SAVE_HANDLER = 'admin.system.translations.action.save';

    /**
     * Sets the shared action registry, editor transport, and reset handler
     */
    public function __construct(
        private ModuleActionRegistry $actions,
    ) {}

    /**
     * Connects a single, editable operation module
     */
    public function register(): void
    {
        $this->actions->register(
            'system.translations',
            new ModuleActionDefinition(
                'save',
                'system.translations.edit',
                'admin.common.save',
                null,
                true,
            ),
            self::SAVE_HANDLER,
        );
        $this->actions->register(
            'system.translations',
            new ModuleActionDefinition(
                'reset',
                'system.translations.edit',
                'translations.actions.reset',
                new ConfirmationDefinition('translations.confirm.reset'),
                true,
            ),
            TranslationsResetAction::class,
        );
        $this->actions->register(
            'system.translations',
            new ModuleActionDefinition(
                'bulk-reset',
                'system.translations.edit',
                'translations.actions.bulk_reset',
                new ConfirmationDefinition('translations.confirm.bulk_reset'),
                true,
            ),
            TranslationsBulkResetAction::class,
        );
    }
}
