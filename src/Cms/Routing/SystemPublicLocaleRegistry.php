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

namespace Lemonade\Admin\Cms\Routing;

use Lemonade\Admin\Localization\LanguageRegistry;
use Lemonade\Cms\Routing\Locale\PublicLocaleRegistryInterface;
use Lemonade\Cms\Routing\Locale\PublicLocaleSnapshot;

/**
 * Exposes the system language catalog to public CMS routing
 */
final readonly class SystemPublicLocaleRegistry implements PublicLocaleRegistryInterface
{
    /**
     * Configures the canonical language registry for the Admin platform
     */
    public function __construct(private readonly LanguageRegistry $languages) {}

    /**
     * Returns a cached snapshot of the system languages for public routing
     */
    public function snapshot(): PublicLocaleSnapshot
    {
        return $this->languages->publicLocaleSnapshot();
    }
}
