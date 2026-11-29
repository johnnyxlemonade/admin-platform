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

namespace Lemonade\Admin\Tests\Unit\System\Translations;

use Lemonade\Admin\Action\Presentation\ModuleActionPresentationFactory;
use Lemonade\Admin\Auth\AuthenticatedUser;
use Lemonade\Admin\Auth\LocalAdminPrincipal;
use Lemonade\Admin\Authorization\AuthorizationService;
use Lemonade\Admin\Authorization\CurrentPrincipalProviderInterface;
use Lemonade\Admin\DataGrid\Action\DataGridRowActionDefinition;
use Lemonade\Admin\DataGrid\Action\DataGridRowActionKind;
use Lemonade\Admin\DataGrid\Action\DataGridRowActionPlacement;
use Lemonade\Admin\DataGrid\DataGridRowDefinition;
use Lemonade\Admin\System\Translations\DataGrid\TranslationsDataGrid;
use Lemonade\Admin\System\Translations\TranslationsCatalog;
use Lemonade\Framework\Database\Connection\ConnectionInterface;
use Lemonade\Framework\Database\Database;
use Lemonade\Framework\Database\DatabaseDriverInterface;
use Lemonade\Framework\Localization\Config\LocalizationConfig;
use Lemonade\Framework\Localization\Config\LocalizationUrlConfig;
use Lemonade\Framework\Localization\TranslationOverrideProviderInterface;
use Lemonade\Framework\Localization\TranslationSourceCatalogInterface;
use Lemonade\Framework\Localization\TranslatorInterface;
use Lemonade\Framework\Routing\ControllerAction;
use Lemonade\Framework\Routing\Router;
use Lemonade\Framework\Routing\UrlGenerator;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

/**
 * Verifies the modal editing and canonical selection contract for the translation grid
 */
final class TranslationsDataGridActionsContractTest extends TestCase
{
    /**
     * Verifies that editing is always available and resetting requires an override
     */
    public function testRowActionsRespectOverrideStateAndEditPermission(): void
    {
        $default = $this->row(overridden: false, canEdit: true);
        self::assertSame(['edit'], array_column($default['actions'], 'key'));
        self::assertSame('modal', $default['actions'][0]['kind']);
        self::assertSame('/admin/api/modal/translations/15/edit', $default['actions'][0]['modalUrl']);
        self::assertSame([[
            'type' => 'link',
            'value' => 'module.name',
            'url' => '#',
            'modalUrl' => '/admin/api/modal/translations/15/edit',
            'modalSize' => 'large',
        ]], $default['cells']['key']);

        $overridden = $this->row(overridden: true, canEdit: true);
        self::assertSame(['edit', 'reset'], array_column($overridden['actions'], 'key'));
        self::assertSame('mutation', $overridden['actions'][1]['kind']);
        self::assertSame('translations.confirm.reset', $overridden['actions'][1]['confirm']);

        $viewOnly = $this->row(overridden: true, canEdit: false);
        self::assertSame([], $viewOnly['actions']);
        self::assertSame('module.name', $viewOnly['cells']['key']);
    }

    /**
     * Verifies that the bulk action activates standard selection only for the user with edit permissions
     */
    public function testBulkResetEnablesCanonicalSelectionOnlyWithEditPermission(): void
    {
        $editableGrid = $this->grid(canEdit: true);
        $definition = $editableGrid->dataGridDefinition();
        $bulkActions = $definition->bulkActions();

        self::assertTrue($definition->selectionEnabled());
        $actionsColumn = array_values(array_filter(
            $definition->columns(),
            static fn($column): bool => $column->key() === 'actions',
        ));
        self::assertCount(1, $actionsColumn);
        self::assertNull($actionsColumn[0]->sortKey());
        $keyColumn = array_values(array_filter(
            $definition->columns(),
            static fn($column): bool => $column->key() === 'key',
        ));
        self::assertCount(1, $keyColumn);
        self::assertSame('key', $keyColumn[0]->sortKey());
        self::assertCount(1, $bulkActions);
        self::assertSame('bulk-reset', $bulkActions[0]->action());
        self::assertSame('/admin/system/translations/ajax', $bulkActions[0]->endpoint());
        self::assertSame(['all', 'default', 'overridden', 'missing'], $bulkActions[0]->allowedViews());
        self::assertSame('translations.confirm.bulk_reset', $bulkActions[0]->confirmation()?->messageKey());

        self::assertFalse($this->grid(canEdit: false)->dataGridDefinition()->selectionEnabled());
    }

    /**
     * Returns a serialized row with the presentation action corresponding to the permission
     *
     * @return array<string,mixed>
     */
    private function row(bool $overridden, bool $canEdit): array
    {
        $grid = $this->grid($canEdit);
        $method = new ReflectionMethod($grid, 'row');
        $row = $method->invoke($grid, [
            'id' => 15,
            'locale' => 'cs',
            'owner' => 'system.translations',
            'group' => 'translations',
            'key' => 'module.name',
            'source' => 'Překlady',
            'effective' => 'Překlady',
            'overrideValue' => $overridden ? 'Vlastní překlady' : null,
            'overridden' => $overridden,
            'missingSource' => false,
        ], [
            'default' => 'Výchozí',
            'overridden' => 'Upraveno',
            'missing' => 'Chybí překlad',
        ]);

        self::assertInstanceOf(DataGridRowDefinition::class, $row);

        return $row->toArray();
    }

    /**
     * Constructs a grid with a minimal source catalog and the specified permissions
     */
    private function grid(bool $canEdit): TranslationsDataGrid
    {
        $sources = self::createStub(TranslationSourceCatalogInterface::class);
        $sources->method('entries')->willReturn([]);
        $overrides = self::createStub(TranslationOverrideProviderInterface::class);
        $overrides->method('group')->willReturn([]);
        $translator = self::createStub(TranslatorInterface::class);
        $translator->method('get')->willReturnCallback(static fn(string $key): string => $key);
        $translator->method('group')->willReturn([
            'status.default' => 'Výchozí',
            'status.overridden' => 'Upraveno',
            'status.missing' => 'Chybí překlad',
        ]);

        return new TranslationsDataGrid(
            catalog: new TranslationsCatalog($sources, $translator, $overrides),
            config: new LocalizationConfig('cs', 'cs', ['cs', 'en'], new LocalizationUrlConfig(false, 'localized.', '/{locale}', 'locale', false)),
            translator: $translator,
            authorization: $this->authorization($canEdit),
            actionPresentation: $this->actionPresentation($canEdit),
            urls: $this->urls(),
        );
    }

    /**
     * Constructs a local user authorization with an optional edit permission
     */
    private function authorization(bool $canEdit): AuthorizationService
    {
        $principals = self::createStub(CurrentPrincipalProviderInterface::class);
        $connection = self::createStub(ConnectionInterface::class);
        $connection->method('select')->willReturn($canEdit ? [['id' => 1]] : []);
        if ($canEdit) {
            $user = new AuthenticatedUser(7, 'admin@example.test');
            $principals->method('currentUser')->willReturn($user);
            $principals->method('currentPrincipal')->willReturn(new LocalAdminPrincipal($user));
        } else {
            $principals->method('currentUser')->willReturn(null);
            $principals->method('currentPrincipal')->willReturn(null);
        }

        return new AuthorizationService(
            currentUser: $principals,
            database: new Database($connection, self::createStub(DatabaseDriverInterface::class)),
        );
    }

    /**
     * Constructs the row reset action only for users with edit permissions
     */
    private function actionPresentation(bool $canEdit): ModuleActionPresentationFactory
    {
        $presentation = self::createStub(ModuleActionPresentationFactory::class);
        $presentation->method('rowAction')->willReturnCallback(static function (
            string $moduleCode,
            string $action,
            int $entityId,
            DataGridRowActionPlacement $placement,
        ) use ($canEdit): ?DataGridRowActionDefinition {
            if (!$canEdit || $moduleCode !== 'system.translations' || $action !== 'reset') {
                return null;
            }

            return new DataGridRowActionDefinition(
                key: 'reset',
                label: 'Reset',
                url: '/admin/translations/ajax/' . $entityId,
                method: 'POST',
                confirmation: new \Lemonade\Admin\Action\Presentation\ConfirmationDefinition('translations.confirm.reset'),
                kind: DataGridRowActionKind::Mutation,
                placement: $placement,
                refresh: true,
            );
        });

        return $presentation;
    }

    /**
     * Generates URLs for modal and bulk action transport
     */
    private function urls(): UrlGenerator
    {
        $router = new Router();
        $router->getNamed('admin.api.modal.edit', '/admin/api/modal/{module}/{id}/edit', ControllerAction::for('EditorModalController', 'edit'));
        $router->postNamed('admin.system.module.ajax.create', '/admin/system/{module}/ajax', ControllerAction::for('ModuleActionController', 'create'));

        return new UrlGenerator($router);
    }
}
