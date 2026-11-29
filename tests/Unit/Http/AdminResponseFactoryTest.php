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

namespace Lemonade\Admin\Tests\Unit\Http;

use Lemonade\Admin\Editor\Lock\EditorLockOwner;
use Lemonade\Admin\Http\AdminAuthorizationResponseHandler;
use Lemonade\Admin\Http\AdminResponseFactory;
use Lemonade\Admin\Localization\AdminUiLocale;
use Lemonade\Admin\Presentation\AdminPageRenderer;
use Lemonade\Admin\Routing\AdminRoutingConfiguration;
use Lemonade\Framework\Core\Http\ResponseBuilder;
use Lemonade\Framework\Http\Request\HttpRequestInspector;
use Lemonade\Framework\Http\Response\Responses;
use Lemonade\Framework\Localization\TranslatorInterface;
use Lemonade\Framework\Routing\UrlGenerator;
use Lemonade\Framework\Session\Flash\FlashBagInterface;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

/**
 * Verifies JSON responses for administrative AJAX conflicts
 */
final class AdminResponseFactoryTest extends TestCase
{
    /**
     * Returns the owner's payload as a canonical JSON payload for the AJAX action
     */
    public function testRecordLockedJsonRequestReturnsOwnerPayloadWithoutRedirect(): void
    {
        $flash = $this->createMock(FlashBagInterface::class);
        $flash->expects(self::never())->method('set');

        $response = $this->factory($flash)->recordLocked(
            $this->jsonRequest(),
            '/admin/system/roles',
            new EditorLockOwner(42, 'Petr Novák'),
        );

        self::assertSame(409, $response->getStatusCode());
        self::assertSame([
            'success' => false,
            'error' => [
                'code' => 'lock_conflict',
                'messageKey' => AdminAuthorizationResponseHandler::RECORD_LOCKED_BY_MESSAGE_KEY,
                'lockedBy' => ['userId' => 42, 'displayName' => 'Petr Novák'],
            ],
            'messageKey' => AdminAuthorizationResponseHandler::RECORD_LOCKED_BY_MESSAGE_KEY,
            'messageParams' => ['name' => 'Petr Novák'],
        ], json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR));
    }

    /**
     * Returns a JSON payload representing a concurrent modification as the canonical payload for an AJAX action
     */
    public function testRecordConflictJsonRequestReturnsPayloadWithoutRedirect(): void
    {
        $flash = $this->createMock(FlashBagInterface::class);
        $flash->expects(self::never())->method('set');

        $response = $this->factory($flash)->recordConflict(
            $this->jsonRequest(),
            '/admin/system/roles/edit/2',
        );

        self::assertSame(409, $response->getStatusCode());
        self::assertSame([
            'success' => false,
            'error' => [
                'code' => 'lock_conflict',
                'messageKey' => AdminAuthorizationResponseHandler::RECORD_CONFLICT_MESSAGE_KEY,
            ],
            'messageKey' => AdminAuthorizationResponseHandler::RECORD_CONFLICT_MESSAGE_KEY,
        ], json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR));
    }

    /**
     * Creates a JSON HTTP request for the admin interface
     */
    private function jsonRequest(): ServerRequest
    {
        return (new ServerRequest('GET', '/admin/system/roles/edit/2'))
            ->withHeader('Accept', 'application/json');
    }

    /**
     * Creates a response factory with a real flash handler and an HTTP response builder
     *
     * @param FlashBagInterface&MockObject $flash
     */
    private function factory(FlashBagInterface $flash): AdminResponseFactory
    {
        /** @var AdminPageRenderer $pages */
        $pages = (new ReflectionClass(AdminPageRenderer::class))->newInstanceWithoutConstructor();
        /** @var AdminUiLocale $locale */
        $locale = (new ReflectionClass(AdminUiLocale::class))->newInstanceWithoutConstructor();
        /** @var UrlGenerator $urls */
        $urls = (new ReflectionClass(UrlGenerator::class))->newInstanceWithoutConstructor();
        $responseFactory = new Psr17Factory();

        return new AdminResponseFactory(
            authorization: new AdminAuthorizationResponseHandler(
                (new ReflectionClass(HttpRequestInspector::class))->newInstanceWithoutConstructor(),
                new AdminRoutingConfiguration('/admin'),
            ),
            pages: $pages,
            locale: $locale,
            translator: self::createStub(TranslatorInterface::class),
            flash: $flash,
            urls: $urls,
            responses: new Responses(new ResponseBuilder($responseFactory, $responseFactory)),
        );
    }
}
