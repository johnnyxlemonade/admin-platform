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

namespace Lemonade\Admin\Cms\Content;

use Lemonade\Cms\CmsPublicationState;

/**
 * Returns the stored publication values in the format of editor fields
 */
final class CmsPublicationEditorValues
{
    private function __construct() {}

    /**
     * @param list<array<string, mixed>> $translations
     * @return array{publication_state:string,published_at:string}
     */
    public static function forLocale(array $translations, string $locale): array
    {
        foreach ($translations as $translation) {
            if (($translation['locale'] ?? null) !== $locale) {
                continue;
            }

            $date = (string) ($translation['published_at'] ?? '');

            return [
                'publication_state' => CmsPublicationState::from((int) $translation['publication_state'])->getEditorValue(),
                'published_at' => $date === '' ? '' : str_replace(' ', 'T', substr($date, 0, 16)),
            ];
        }

        return ['publication_state' => CmsPublicationState::New->getEditorValue(), 'published_at' => ''];
    }
}
