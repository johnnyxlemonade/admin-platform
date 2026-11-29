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

namespace Lemonade\Admin\Navigation\Http\Controller;

use Lemonade\Admin\Http\AdminErrorCode;
use Lemonade\Admin\Localization\AdminUiLocale;
use Lemonade\Admin\Localization\ClientTranslationCatalog;
use Lemonade\Admin\Navigation\AdminNavigation;
use Lemonade\Admin\Navigation\AdminNavigationGroup;
use Lemonade\Admin\Navigation\AdminNavigationItem;
use Lemonade\Framework\Core\Http\RequestData;
use Lemonade\Framework\Http\HttpStatus as HttpStatusCode;
use Lemonade\Framework\Http\Response\Responses;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Provides translated labels for the current navigation for the client
 */
final readonly class NavigationTranslationController
{
    /**
     * Sets the localization, directory, navigation, and JSON response
     */
    public function __construct(
        private AdminUiLocale $uiLocale,
        private ClientTranslationCatalog $catalog,
        private AdminNavigation $navigation,
        private Responses $responses,
    ) {}

    /**
     * Returns the translated groups and items available to the current user
     */
    public function index(ServerRequestInterface $request): ResponseInterface
    {
        $requestData = new RequestData($request);
        $requestedLocale = $requestData->query('locale');
        if ($requestedLocale !== null && (!is_string($requestedLocale) || !$this->uiLocale->supports($requestedLocale))) {
            return $this->responses->json([
                'error' => ['code' => AdminErrorCode::UNSUPPORTED_LOCALE->value],
            ], HttpStatusCode::UNPROCESSABLE_ENTITY->value);
        }
        $locale = $this->uiLocale->resolve(
            $requestedLocale,
            is_string($requestData->cookie('lemonade_locale')) ? $requestData->cookie('lemonade_locale') : null,
        );
        $groups = [];
        $items = [];
        foreach ($this->navigation->items() as $entry) {
            if ($entry instanceof AdminNavigationItem) {
                $items[] = ['id' => $entry->key(), 'label' => ($entry->labelKey() === null ? $entry->label() : $this->label($entry->labelKey(), $locale))];

                continue;
            }

            if ($entry instanceof AdminNavigationGroup) {
                $groups[] = ['id' => $entry->key(), 'label' => $this->label($entry->labelKey(), $locale)];
                foreach ($entry->items() as $item) {
                    $items[] = ['id' => $item->key(), 'label' => ($item->labelKey() === null ? $item->label() : $this->label($item->labelKey(), $locale))];
                }
            }
        }

        return $this->responses->json(['groups' => $groups, 'items' => $items])
            ->withHeader('Cache-Control', 'private, no-cache')
            ->withHeader('Vary', 'Cookie');
    }

    /**
     * Returns the translated label based on the localization key
     */
    private function label(string $key, string $locale): string
    {
        $parts = explode('.', $key);
        $group = array_shift($parts);
        $value = $group === null ? [] : $this->catalog->export($group, $locale);
        foreach ($parts as $part) {
            if (!is_array($value) || !array_key_exists($part, $value)) {
                return $key;
            }

            $value = $value[$part];
        }

        return is_string($value) ? $value : $key;
    }
}
