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
use Lemonade\Framework\Session\Contract\SessionInterface;

/**
 * Enables and determines the user interface language for the administration interface
 */
final readonly class AdminUiLocale
{
    public const array SUPPORTED_LOCALES = ['cs', 'en'];

    private const string SESSION_KEY = 'admin.ui.locale';

    /**
     * Configures the admin session and translator
     */
    public function __construct(
        private SessionInterface $session,
        private TranslatorInterface $translator,
    ) {}

    /**
     * Activates the supported language from the request, cookie, or session and returns it
     */
    public function activate(?string $requestedLocale = null, ?string $cookieLocale = null): string
    {
        $this->session->start();

        $requested = $this->normalizeSupportedLocale($requestedLocale)
            ?? $this->normalizeSupportedLocale($cookieLocale);
        if ($requested !== null) {
            $this->session->set(self::SESSION_KEY, $requested);
        }

        $stored = $this->session->get(self::SESSION_KEY);
        $locale = $this->normalizeSupportedLocale(is_string($stored) ? $stored : null)
            ?? $this->defaultLocale();

        $this->translator->setLocale($locale);

        return $locale;
    }

    /**
     * Returns the supported language without changing the session and translator
     */
    public function resolve(?string $requestedLocale = null, ?string $cookieLocale = null): string
    {
        return $this->normalizeSupportedLocale($requestedLocale)
            ?? $this->normalizeSupportedLocale($cookieLocale)
            ?? $this->defaultLocale();
    }

    /**
     * Returns the supported languages for the administration interface
     *
     * @return list<string>
     */
    public function supportedLocales(): array
    {
        return self::SUPPORTED_LOCALES;
    }

    /**
     * Determines whether the specified language is supported by the administration interface
     */
    public function supports(string $locale): bool
    {
        return $this->normalizeSupportedLocale($locale) !== null;
    }

    /**
     * Returns the default administration language
     */
    private function defaultLocale(): string
    {
        return self::SUPPORTED_LOCALES[0];
    }

    /**
     * Normalizes the language and returns it only if it is supported
     */
    private function normalizeSupportedLocale(?string $locale): ?string
    {
        if ($locale === null) {
            return null;
        }

        $normalized = strtolower(trim($locale));

        return in_array($normalized, $this->supportedLocales(), true) ? $normalized : null;
    }
}
