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

namespace Lemonade\Admin\Localization;

use Lemonade\Framework\Localization\TranslatorInterface;

/**
 * Sklada preklady administrace do hierarchie pro klientsky loader
 */
final readonly class ClientTranslationCatalog
{
    /**
     * Nastavuje prekladac, ktery poskytuje zdrojove skupiny
     */
    public function __construct(
        private TranslatorInterface $translator,
    ) {}

    /**
     * Prevadi plochou skupinu prekladu do hierarchie pro prohlizec
     *
     * @return array<string, mixed>
     */
    public function export(string $group, string $locale): array
    {
        $catalog = [];

        foreach ($this->translator->group($group, $locale) as $key => $value) {
            $this->put($catalog, $key, $value);
        }

        return $catalog;
    }

    /**
     * Vklada hodnotu pod teckove rozdeleny klic do katalogu
     *
     * @param array<string, mixed> $catalog
     */
    private function put(array &$catalog, string $key, string $value): void
    {
        $parts = explode('.', $key);
        $target = & $catalog;

        foreach ($parts as $part) {
            if ($part === '') {
                return;
            }

            if (!isset($target[$part]) || !is_array($target[$part])) {
                $target[$part] = [];
            }

            $target = & $target[$part];
        }

        $target = $value;
    }
}
