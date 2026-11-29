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

namespace Lemonade\Admin\Tests\Unit\DataGrid;

use InvalidArgumentException;
use Lemonade\Admin\DataGrid\DataGridColumnDefinition;
use Lemonade\Admin\DataGrid\DataGridDefinition;
use Lemonade\Admin\DataGrid\DataGridFilterDefinition;
use Lemonade\Admin\DataGrid\Query\DataGridQueryValidator;
use Lemonade\Admin\Select\SelectOptionDefinition;
use Lemonade\Admin\Select\StaticSelectOptionSource;
use PHPUnit\Framework\TestCase;

final class DataGridQueryValidatorTest extends TestCase
{
    /**
     * This scalar filter preserves decimal precision and rejects unauthorized SQL input
     */
    public function testExplicitScalarFilterPreservesExactInputAndRejectsInjection(): void
    {
        $filter = new DataGridFilterDefinition('price', new StaticSelectOptionSource([]), inputType: 'number', valuePattern: '/^-?[0-9]{1,16}(?:\.[0-9]{1,8})?$/D');
        $definition = new DataGridDefinition('test', [], false, [$filter], null, 'asc', 25, 100);
        $validator = new DataGridQueryValidator();
        self::assertSame('1234567890123456.12345678', $validator->validate($definition, ['price' => '1234567890123456.12345678'])->filter('price'));
        $this->expectException(InvalidArgumentException::class);
        $validator->validate($definition, ['price' => '1 OR 1=1']);
    }

    public function testAsyncSelectAcceptsOnlyConfiguredRecordIds(): void
    {
        $filter = new DataGridFilterDefinition(
            'relation',
            new StaticSelectOptionSource([]),
            valuePattern: '/^[1-9][0-9]{0,18}$/D',
            asyncUrl: '/relations',
        );
        $definition = new DataGridDefinition('test', [], false, [$filter]);
        $validator = new DataGridQueryValidator();

        self::assertSame('42', $validator->validate($definition, ['relation' => '42'])->filter('relation'));
        self::assertSame('/relations', $filter->asyncUrl());
        foreach (['0', '01', '42 OR 1=1', '99999999999999999999'] as $invalid) {
            try {
                $validator->validate($definition, ['relation' => $invalid]);
                self::fail('Invalid relation ID accepted.');
            } catch (InvalidArgumentException) {
                // The grid rejects forged or malformed record IDs.
            }
        }
    }

    public function testItNormalizesAValidQuery(): void
    {
        $query = (new DataGridQueryValidator())->validate($this->definition(), ['page' => '2', 'pageSize' => '25', 'sort' => 'email', 'direction' => 'desc', 'q' => ' user ', 'status' => 'active']);

        self::assertSame(2, $query->page());
        self::assertSame(25, $query->pageSize());
        self::assertSame('email', $query->sortKey());
        self::assertSame('desc', $query->sortDirection());
        self::assertSame('user', $query->search());
        self::assertSame('active', $query->filter('status'));
    }

    public function testItUsesTheDefaultAscendingSortWhenTheRequestDoesNotSelectSort(): void
    {
        $query = (new DataGridQueryValidator())->validate($this->definition(), []);

        self::assertSame('email', $query->sortKey());
        self::assertSame('asc', $query->sortDirection());
    }

    public function testItUsesTheDefaultDescendingSortWhenTheRequestDoesNotSelectSort(): void
    {
        $query = (new DataGridQueryValidator())->validate($this->definition(defaultSortDirection: 'desc'), []);

        self::assertSame('email', $query->sortKey());
        self::assertSame('desc', $query->sortDirection());
    }

    public function testItNormalizesExplicitAscendingAndDescendingSorts(): void
    {
        $validator = new DataGridQueryValidator();

        self::assertSame('asc', $validator->validate($this->definition(), ['sort' => 'email', 'direction' => 'asc'])->sortDirection());
        self::assertSame('desc', $validator->validate($this->definition(), ['sort' => 'email', 'direction' => 'desc'])->sortDirection());
    }

    public function testItUsesAscendingDirectionWhenAnExplicitSortOmitsDirection(): void
    {
        $query = (new DataGridQueryValidator())->validate($this->definition(), ['sort' => 'email']);

        self::assertSame('asc', $query->sortDirection());
    }

    public function testItFallsBackFromAStaleStoredSortKey(): void
    {
        $query = (new DataGridQueryValidator())->validate($this->definition(defaultSortDirection: 'desc'), [
            'sort' => 'removedColumn',
            'direction' => 'asc',
        ]);

        self::assertSame('email', $query->sortKey());
        self::assertSame('desc', $query->sortDirection());
    }

    public function testItAcceptsAGridWithoutSortableColumns(): void
    {
        $definition = new DataGridDefinition(
            id: 'tree',
            columns: [new DataGridColumnDefinition('title', 'test.fields.title')],
            searchEnabled: false,
            filters: [],
        );

        $query = (new DataGridQueryValidator())->validate($definition, [
            'sort' => 'removedColumn',
            'direction' => 'sideways',
        ]);

        self::assertNull($definition->defaultSortKey());
        self::assertSame('', $query->sortKey());
        self::assertSame('', $query->sortDirection());
    }

    public function testColumnVisibilityDefaultsRemainBackwardCompatible(): void
    {
        $fixed = new DataGridColumnDefinition('title', 'test.fields.title');
        $optional = new DataGridColumnDefinition(
            'order',
            'test.fields.order',
            configurable: true,
            visibleByDefault: false,
        );

        self::assertFalse($fixed->configurable());
        self::assertTrue($fixed->visibleByDefault());
        self::assertTrue($optional->configurable());
        self::assertFalse($optional->visibleByDefault());
    }

    /**
     * Enables canonical views based on a filter other than the lifecycle status
     */
    public function testItExposesAnExplicitTypeViewFilter(): void
    {
        $typeFilter = new DataGridFilterDefinition('type', new StaticSelectOptionSource([
            new SelectOptionDefinition('image', 'Images'),
            new SelectOptionDefinition('document', 'Documents'),
        ]));
        $definition = new DataGridDefinition(
            id: 'media',
            columns: [new DataGridColumnDefinition('name', 'media.fields.name', 'name')],
            searchEnabled: true,
            filters: [
                $typeFilter,
                new DataGridFilterDefinition('status', new StaticSelectOptionSource([
                    new SelectOptionDefinition('active', 'Active'),
                    new SelectOptionDefinition('deleted', 'Deleted'),
                ])),
            ],
            defaultSortKey: 'name',
            defaultSortDirection: 'asc',
            defaultPageSize: 20,
            maximumPageSize: 100,
            viewFilterKey: 'type',
        );

        self::assertSame($typeFilter, $definition->viewFilter());
        self::assertSame('image', (new DataGridQueryValidator())->validate($definition, ['type' => 'image', 'status' => 'deleted'])->filter('type'));
    }

    public function testDefinitionRejectsAnUndeclaredDefaultSortKey(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new DataGridDefinition(
            id: 'test',
            columns: [new DataGridColumnDefinition('email', 'test.fields.email', 'email')],
            searchEnabled: false,
            filters: [],
            defaultSortKey: 'name',
            defaultSortDirection: 'sideways',
            defaultPageSize: 20,
            maximumPageSize: 100,
        );
    }

    public function testDefinitionRejectsDuplicateSortableColumnSortKeys(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new DataGridDefinition(
            id: 'test',
            columns: [
                new DataGridColumnDefinition('user', 'test.fields.user', 'email'),
                new DataGridColumnDefinition('email', 'test.fields.email', 'email'),
            ],
            searchEnabled: false,
            filters: [],
            defaultSortKey: 'email',
            defaultSortDirection: 'asc',
            defaultPageSize: 20,
            maximumPageSize: 100,
        );
    }

    public function testDefinitionRejectsAnInvalidDefaultSortDirection(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new DataGridDefinition(
            id: 'test',
            columns: [new DataGridColumnDefinition('email', 'test.fields.email', 'email')],
            searchEnabled: false,
            filters: [],
            defaultSortKey: 'email',
            defaultSortDirection: 'sideways',
            defaultPageSize: 20,
            maximumPageSize: 100,
        );
    }

    public function testItRejectsInvalidPublicInput(): void
    {
        $validator = new DataGridQueryValidator();
        $rejected = 0;

        foreach ([['sort' => 'email', 'direction' => 'sideways'], ['status' => 'unknown'], ['page' => '0'], ['pageSize' => '101']] as $input) {
            try {
                $validator->validate($this->definition(), $input);
                self::fail('Invalid DataGrid query was accepted.');
            } catch (InvalidArgumentException) {
                $rejected++;
            }
        }

        self::assertSame(4, $rejected);
    }

    private function definition(string $defaultSortDirection = 'asc'): DataGridDefinition
    {
        return new DataGridDefinition(
            id: 'test',
            columns: [new DataGridColumnDefinition('email', 'test.fields.email', 'email')],
            searchEnabled: true,
            filters: [new DataGridFilterDefinition('status', new StaticSelectOptionSource([new SelectOptionDefinition('active', 'Active'), new SelectOptionDefinition('inactive', 'Inactive')]))],
            defaultSortKey: 'email',
            defaultSortDirection: $defaultSortDirection,
            defaultPageSize: 20,
            maximumPageSize: 100,
        );
    }
}
