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

namespace Lemonade\Admin\Dashboard;

use InvalidArgumentException;
use Lemonade\Admin\Icon\AdminIcon;

/**
 * Configures the content and display of dashboard widgets
 */
final readonly class DashboardWidgetPresentation
{
    /**
     * Creates a widget display with translations, a template, and an optional icon
     */
    public function __construct(
        private string $translationGroup,
        private string $titleKey,
        private string|null $descriptionKey,
        private AdminIcon|null $icon,
        private string $contentView,
        private string|null $emptyMessageKey = null,
        private DashboardWidgetSkeleton $skeleton = DashboardWidgetSkeleton::List,
    ) {
        if ($this->translationGroup === '' || $this->titleKey === '' || $this->contentView === '') {
            throw new InvalidArgumentException('Dashboard widget presentation fields must not be empty.');
        }

        if (preg_match('/^[a-z][a-z0-9_-]*$/', $this->translationGroup) !== 1) {
            throw new InvalidArgumentException('Dashboard widget translation group must be normalized.');
        }

        if ($this->descriptionKey === '' || $this->emptyMessageKey === '') {
            throw new InvalidArgumentException('Optional dashboard widget translation keys must not be empty strings.');
        }
    }

    /**
     * Returns a group of client-side widget translations
     */
    public function translationGroup(): string
    {
        return $this->translationGroup;
    }

    /**
     * Returns the translation key for the widget title
     */
    public function titleKey(): string
    {
        return $this->titleKey;
    }

    /**
     * Returns the optional translation key for the widget description
     */
    public function descriptionKey(): string|null
    {
        return $this->descriptionKey;
    }

    /**
     * Returns an optional widget icon
     */
    public function icon(): AdminIcon|null
    {
        return $this->icon;
    }

    /**
     * Returns the content template for widgets
     */
    public function contentView(): string
    {
        return $this->contentView;
    }

    /**
     * Returns an optional key for translating the empty state message
     */
    public function emptyMessageKey(): string|null
    {
        return $this->emptyMessageKey;
    }

    /**
     * Returns the loading skeleton widgets
     */
    public function skeleton(): DashboardWidgetSkeleton
    {
        return $this->skeleton;
    }
}
