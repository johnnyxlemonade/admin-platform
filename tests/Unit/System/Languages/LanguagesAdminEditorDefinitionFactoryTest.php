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

namespace Lemonade\Admin\Tests\Unit\System\Languages;

use Lemonade\Admin\Editor\AdminEditor\AdminEditorDefinition;
use Lemonade\Admin\Editor\AdminEditor\Field\AdminEditorStatusVariant;
use Lemonade\Admin\Editor\AdminEditor\Field\NativeInputType;
use Lemonade\Admin\Editor\AdminEditor\Field\SelectField;
use Lemonade\Admin\Editor\AdminEditor\Field\StatusDisplayField;
use Lemonade\Admin\Editor\AdminEditor\Field\TextInputField;
use Lemonade\Admin\Editor\AdminEditor\Layout\FieldGroupBlock;
use Lemonade\Admin\System\Languages\Editor\LanguagesAdminEditorDefinitionFactory;
use Lemonade\Admin\System\Languages\Models\LanguageRecord;
use Lemonade\Framework\Routing\ControllerAction;
use Lemonade\Framework\Routing\Router;
use Lemonade\Framework\Routing\UrlGenerator;
use PHPUnit\Framework\TestCase;

final class LanguagesAdminEditorDefinitionFactoryTest extends TestCase
{
    public function testModalCreateDefinitionKeepsEditableCodeAndCreateTransport(): void
    {
        $editor = $this->factory()->modalCreate();
        $fields = $this->modalFields($editor);

        self::assertSame('/admin/system/languages/create', $editor->form()->action());
        self::assertSame('/admin/system/languages/ajax', $editor->form()->actionUrl());
        self::assertSame('create', $editor->form()->actionKey());
        self::assertTrue($editor->form()->novalidate());
        self::assertSame([], $editor->tabs());
        self::assertInstanceOf(SelectField::class, $fields['preset']);
        self::assertSame('Czech — čeština', $fields['preset']->selectOptions()['cs']);
        self::assertInstanceOf(TextInputField::class, $fields['code']);
        self::assertSame(NativeInputType::Text, $fields['code']->inputType());
        self::assertTrue($fields['code']->isRequired());
        self::assertInstanceOf(TextInputField::class, $fields['sort_order']);
        self::assertSame(NativeInputType::Number, $fields['sort_order']->inputType());
        self::assertSame([
            ['preset' => 12],
            ['name' => 12],
            ['code' => 6, 'sort_order' => 6],
        ], $this->modalLayoutRows($editor));
    }

    public function testModalCreateDefinitionDoesNotExposeStatusOrLegacyNativeName(): void
    {
        $editor = $this->factory()->modalCreate();
        $fields = $this->modalFields($editor);

        self::assertArrayNotHasKey('native_name', $fields);
        self::assertArrayNotHasKey('enabled', $fields);
        self::assertArrayHasKey('preset', $fields);
        self::assertInstanceOf(TextInputField::class, $fields['code']);
        self::assertTrue($fields['code']->isRequired());
    }

    public function testModalDefinitionUsesOneNameAndReadonlyCodeAndStatus(): void
    {
        $editor = $this->factory()->modal($this->language(enabled: false));
        $fields = $this->modalFields($editor);

        self::assertArrayNotHasKey('native_name', $fields);
        self::assertSame([
            ['name' => 12],
            ['code' => 6, 'enabled' => 6],
            ['sort_order' => 4],
        ], $this->modalLayoutRows($editor));
        self::assertInstanceOf(TextInputField::class, $fields['code']);
        self::assertTrue($fields['code']->isReadonly());
        self::assertInstanceOf(StatusDisplayField::class, $fields['enabled']);
        self::assertSame('languages.list.disabled', $fields['enabled']->displayTranslationKey());
        self::assertSame(AdminEditorStatusVariant::Muted, $fields['enabled']->variant());
    }

    public function testModalDefinitionUsesTheStandardEditActionTransport(): void
    {
        $editor = $this->factory()->modal($this->language());

        self::assertSame('/admin/system/languages/edit/7', $editor->form()->action());
        self::assertSame('/admin/system/languages/ajax/7', $editor->form()->actionUrl());
        self::assertSame('save', $editor->form()->actionKey());
        self::assertSame([], $editor->tabs());
        self::assertCount(3, $editor->blocks());
    }

    /** @return array<string, \Lemonade\Admin\Editor\AdminEditor\Field\AdminEditorFieldDefinition> */
    private function modalFields(AdminEditorDefinition $editor): array
    {
        $fields = [];
        foreach ($editor->blocks() as $block) {
            self::assertInstanceOf(FieldGroupBlock::class, $block);
            foreach ($block->columns() as $column) {
                $field = $column->field();
                self::assertInstanceOf(\Lemonade\Admin\Editor\AdminEditor\Field\AdminEditorFieldDefinition::class, $field);
                $fields[$field->name()] = $field;
            }
        }

        return $fields;
    }

    /** @return list<array<string, int>> */
    private function modalLayoutRows(AdminEditorDefinition $editor): array
    {
        $rows = [];
        foreach ($editor->blocks() as $block) {
            self::assertInstanceOf(FieldGroupBlock::class, $block);
            $row = [];
            foreach ($block->columns() as $column) {
                $span = $column->md();
                self::assertNotNull($span);
                $field = $column->field();
                self::assertInstanceOf(\Lemonade\Admin\Editor\AdminEditor\Field\AdminEditorFieldDefinition::class, $field);
                $row[$field->name()] = $span;
            }
            $rows[] = $row;
        }

        return $rows;
    }

    private function language(bool $enabled = true): LanguageRecord
    {
        return new LanguageRecord(
            id: 7,
            code: 'cs',
            name: 'Čeština',
            enabled: $enabled,
            default: true,
            sortOrder: 0,
        );
    }

    private function factory(): LanguagesAdminEditorDefinitionFactory
    {
        $router = new Router();
        $router->getNamed('admin.system.module.index', '/admin/system/{module}', ControllerAction::for('TestController', 'index'));
        $router->getNamed('admin.system.module.create', '/admin/system/{module}/create', ControllerAction::for('TestController', 'create'));
        $router->getNamed('admin.system.module.edit', '/admin/system/{module}/edit/{id}', ControllerAction::for('TestController', 'edit'));
        $router->postNamed('admin.system.module.ajax.create', '/admin/system/{module}/ajax', ControllerAction::for('TestController', 'create'));
        $router->postNamed('admin.system.module.ajax.entity', '/admin/system/{module}/ajax/{id}', ControllerAction::for('TestController', 'entity'));

        return new LanguagesAdminEditorDefinitionFactory(urls: new UrlGenerator(router: $router));
    }
}
