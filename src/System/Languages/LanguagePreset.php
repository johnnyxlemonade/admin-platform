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

namespace Lemonade\Admin\System\Languages;

use InvalidArgumentException;

/**
 * Describes a canonical system language preset
 */
final readonly class LanguagePreset
{
    /**
     * Sets the static metadata for a language
     */
    public function __construct(
        private string $code,
        private string $displayName,
        private string $nativeName,
    ) {
        if (preg_match('/\\A[a-z]{2}\\z/D', $code) !== 1) {
            throw new InvalidArgumentException('Language preset code must be an ISO 639-1 code.');
        }

        if (trim($displayName) === '' || trim($nativeName) === '') {
            throw new InvalidArgumentException('Language preset names must not be empty.');
        }

    }

    /**
     * Returns the ISO 639-1 language code
     */
    public function code(): string
    {
        return $this->code;
    }

    /**
     * Returns the language name as displayed in English
     */
    public function displayName(): string
    {
        return $this->displayName;
    }

    /**
     * Returns the language name in its native format
     */
    public function nativeName(): string
    {
        return $this->nativeName;
    }
}
