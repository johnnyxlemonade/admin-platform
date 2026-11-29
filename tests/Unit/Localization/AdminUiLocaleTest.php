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

namespace Lemonade\Admin\Tests\Unit\Localization;

use Lemonade\Admin\Localization\AdminUiLocale;
use Lemonade\Framework\Localization\TranslatorInterface;
use Lemonade\Framework\Session\Contract\SessionInterface;
use PHPUnit\Framework\TestCase;

/**
 * Verifies the administration interface locale, independent of public content locale
 */
final class AdminUiLocaleTest extends TestCase
{
    /**
     * Verifies that English can be activated even without configuring the application's language settings
     */
    public function testEnglishUiLocaleCanBeActivated(): void
    {
        $session = $this->createMock(SessionInterface::class);
        $session->expects(self::once())->method('start');
        $session->expects(self::once())->method('set')->with('admin.ui.locale', 'en');
        $session->method('get')->with('admin.ui.locale')->willReturn('en');

        $translator = $this->createMock(TranslatorInterface::class);
        $translator->expects(self::once())->method('setLocale')->with('en')->willReturnSelf();

        $locale = new AdminUiLocale($session, $translator);

        self::assertSame(['cs', 'en'], $locale->supportedLocales());
        self::assertTrue($locale->supports('en'));
        self::assertSame('en', $locale->activate('en'));
    }

    /**
     * Returns Czech for an unsupported UI language
     */
    public function testUnsupportedUiLocaleFallsBackToCzech(): void
    {
        $session = self::createStub(SessionInterface::class);
        $translator = self::createStub(TranslatorInterface::class);
        $locale = new AdminUiLocale($session, $translator);

        self::assertFalse($locale->supports('de'));
        self::assertSame('cs', $locale->resolve('de'));
    }
}
