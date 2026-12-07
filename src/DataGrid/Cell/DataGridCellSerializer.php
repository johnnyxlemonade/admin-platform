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

namespace Lemonade\Admin\DataGrid\Cell;

use LogicException;

/**
 * Converts table cells into a format suitable for display
 */
final readonly class DataGridCellSerializer
{
    /**
     * Converts a typed cell value to a JSON value for DataGrid transport
     *
     * @return string|int|list<array{type:string,value:string,displayValue?:string,url?:string|null,download?:bool,modalUrl?:string|null,modalSize?:string|null,class?:string,translationKey?:string,secondary?:string,thumbnail?:array{url:string|null,alt:string,fallback:string|null,size:string,shape:string}}>
     */
    public static function serialize(DataGridCell $cell): string|int|array
    {
        if ($cell instanceof ScalarCell) {
            return $cell->value();
        }
        if ($cell instanceof LinkCell) {
            $presentation = ['type' => 'link', 'value' => $cell->value(), 'url' => $cell->url()];
            if ($cell->modalUrl() !== null) {
                $presentation['modalUrl'] = $cell->modalUrl();
                if ($cell->modalSize() !== null) {
                    $presentation['modalSize'] = $cell->modalSize();
                }
            }
            return [$presentation];
        }
        if ($cell instanceof CodeCell) {
            return [['type' => 'code', 'value' => $cell->value()]];
        }
        if ($cell instanceof StatusCell) {
            $presentation = ['type' => 'status', 'value' => $cell->value(), 'class' => $cell->variant()->value];
            $translationKey = $cell->translationKey();
            if ($translationKey !== null) {
                $presentation['translationKey'] = $translationKey;
            }

            return [$presentation];
        }
        if ($cell instanceof TranslationCell) {
            return [['type' => 'translation', 'translationKey' => $cell->translationKey(), 'value' => $cell->value()]];
        }
        if ($cell instanceof DateTimeCell) {
            $presentation = ['type' => 'datetime', 'value' => $cell->value()];
            $displayValue = $cell->displayValue();
            if ($displayValue !== null) {
                $presentation['displayValue'] = $displayValue;
            }

            return [$presentation];
        }
        if ($cell instanceof StackedCell) {
            $presentation = [
                'type' => 'stacked',
                'value' => $cell->value(),
                'secondary' => $cell->secondary(),
            ];
            if ($cell->url() !== null) {
                $presentation['url'] = $cell->url();
            }

            return [$presentation];
        }
        if ($cell instanceof ThumbnailCell) {
            $presentation = [
                'type' => 'thumbnail',
                'thumbnail' => $cell->thumbnail()->toArray(),
                'value' => $cell->value(),
                'url' => $cell->url(),
                'secondary' => $cell->secondary(),
            ];
            if ($cell->download()) {
                $presentation['download'] = true;
            }

            return [$presentation];
        }

        throw new LogicException(sprintf('Unsupported DataGrid cell %s.', $cell::class));
    }
}
