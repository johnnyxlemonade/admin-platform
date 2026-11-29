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

namespace Lemonade\Admin\Tests\Unit\System\Notifications;

use Lemonade\Admin\Auth\AuthenticatedUser;
use Lemonade\Admin\Auth\LocalAdminPrincipal;
use Lemonade\Admin\Authorization\AuthorizationService;
use Lemonade\Admin\Authorization\CurrentPrincipalProviderInterface;
use Lemonade\Admin\Export\CsvExport;
use Lemonade\Admin\Http\AdminResponseFactory;
use Lemonade\Admin\Notification\Models\NotificationModel;
use Lemonade\Admin\Notification\NotificationPresentation;
use Lemonade\Admin\System\Notifications\Http\Controller\NotificationsExportController;
use Lemonade\Framework\Core\Http\ResponseBuilder;
use Lemonade\Framework\Database\Connection\ConnectionInterface;
use Lemonade\Framework\Database\Database;
use Lemonade\Framework\Database\DatabaseDriverInterface;
use Lemonade\Framework\Database\DatabaseResultInterface;
use Lemonade\Framework\Http\Response\Responses;
use Lemonade\Framework\Localization\TranslatorInterface;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

/**
 * Verifies the HTTP contract for the notification export to CSV
 */
final class NotificationsExportControllerTest extends TestCase
{
    /**
     * Verifies the CSV download header and the iterable body of the response
     */
    public function testExportReturnsCsvAttachmentForExistingSelection(): void
    {
        $queryNumber = 0;
        $driver = self::createStub(DatabaseDriverInterface::class);
        $driver->method('protect_identifiers')->willReturnCallback(static fn(string $identifier): string => $identifier);
        $driver->method('query')->willReturnCallback(function (string $sql, array|false $bindings) use (&$queryNumber): DatabaseResultInterface {
            unset($sql, $bindings);
            $queryNumber++;

            return $this->databaseResult(match ($queryNumber) {
                1 => [['id' => 3, 'active' => 1, 'deleted_at' => null]],
                2 => [['id' => 3, 'title' => 'Udrzba', 'active' => 1, 'deleted_at' => null, 'created_at' => '2026-10-02 10:00:00', 'updated_at' => '2026-10-02 10:15:00', 'author_first_name' => 'Ada', 'author_last_name' => 'Admin', 'author_email' => 'ada@example.test']],
                3 => [['notification_id' => 3, 'role_name' => 'Editors']],
                default => [],
            });
        });
        $factory = new Psr17Factory();
        $responses = new Responses(new ResponseBuilder($factory, $factory));
        $translator = self::createStub(TranslatorInterface::class);
        $translator->method('get')->willReturnCallback(static function (string $key, array $parameters = []): string {
            return str_replace('{audience}', (string) ($parameters['audience'] ?? ''), $key);
        });
        $controller = new NotificationsExportController(
            authorization: $this->authorization(),
            adminResponses: (new ReflectionClass(AdminResponseFactory::class))->newInstanceWithoutConstructor(),
            notifications: new NotificationModel($driver),
            presentation: new NotificationPresentation(),
            csv: new CsvExport(),
            translator: $translator,
            responses: $responses,
        );

        $response = $controller->export((new ServerRequest('POST', '/admin/notification-management/export'))->withParsedBody(['ids' => ['3']]));

        self::assertSame(CsvExport::CONTENT_TYPE, $response->getHeaderLine('Content-Type'));
        self::assertMatchesRegularExpression('/^attachment; filename="notifications-\d{4}-\d{2}-\d{2}-\d{6}\.csv"$/', $response->getHeaderLine('Content-Disposition'));
        self::assertSame('private, no-store', $response->getHeaderLine('Cache-Control'));
        self::assertStringStartsWith("\xEF\xBB\xBFID;", $response->getBody()->getContents());
        self::assertSame(4, $queryNumber);
    }

    /**
     * Creates an authorization with permission to load notifications
     */
    private function authorization(): AuthorizationService
    {
        $principal = self::createStub(CurrentPrincipalProviderInterface::class);
        $user = new AuthenticatedUser(7, 'admin@example.test');
        $principal->method('currentUser')->willReturn($user);
        $principal->method('currentPrincipal')->willReturn(new LocalAdminPrincipal($user));
        $connection = self::createStub(ConnectionInterface::class);
        $connection->method('select')->willReturn([['id' => 1]]);

        return new AuthorizationService(
            currentUser: $principal,
            database: new Database($connection, self::createStub(DatabaseDriverInterface::class)),
        );
    }

    /**
     * Creates the result of a database query from the provided row
     *
     * @param list<array<string, int|string|null>> $rows
     */
    private function databaseResult(array $rows): DatabaseResultInterface
    {
        $result = self::createStub(DatabaseResultInterface::class);
        $result->method('result_array')->willReturn($rows);

        return $result;
    }
}
