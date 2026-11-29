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

namespace Lemonade\Admin\Notification\Http\Controller;

use Lemonade\Admin\Http\AdminErrorCode;
use Lemonade\Admin\Localization\AdminUiLocale;
use Lemonade\Admin\Notification\NotificationInboxPagination;
use Lemonade\Admin\Notification\NotificationService;
use Lemonade\Framework\Core\Http\RequestData;
use Lemonade\Framework\Http\HttpStatus as HttpStatusCode;
use Lemonade\Framework\Http\Response\Responses;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Provides a JSON inbox, indicating unread notifications, and read/unread status updates
 */
final readonly class NotificationController
{
    /**
     * Configures the inbox service, localization, and JSON responses
     */
    public function __construct(
        private NotificationService $notifications,
        private AdminUiLocale $locale,
        private Responses $responses,
    ) {}

    /**
     * Returns the requested personal inbox page
     */
    public function index(ServerRequestInterface $request): ResponseInterface
    {
        $requestData = new RequestData($request);
        $this->locale->activate(null, (string) $requestData->cookie('lemonade_locale', ''));

        $requestedPage = $requestData->query('page', 1);
        $requestedPerPage = $requestData->query('perPage', 20);
        $page = is_numeric($requestedPage) ? (int) $requestedPage : 1;
        $perPage = is_numeric($requestedPerPage) ? (int) $requestedPerPage : 20;

        return $this->responses->json($this->notifications->inbox(max(1, $page), max(1, min($perPage, NotificationInboxPagination::PER_PAGE))));
    }

    /**
     * Returns the status of unread notifications for the current user
     */
    public function indicator(ServerRequestInterface $request): ResponseInterface
    {
        $requestData = new RequestData($request);
        $this->locale->activate(null, (string) $requestData->cookie('lemonade_locale', ''));

        return $this->responses->json(['hasUnread' => $this->notifications->hasUnread()]);
    }

    /**
     * Handles marking one or all visible notifications as read
     */
    public function action(ServerRequestInterface $request): ResponseInterface
    {
        $payload = (new RequestData($request))->jsonPayload();
        $action = $payload['action'] ?? null;
        if ($action === 'mark-all-read') {
            $this->notifications->markAllRead();

            return $this->responses->json(['success' => true, 'unread' => 0]);
        }
        if ($action === 'mark-read' && isset($payload['id']) && is_numeric($payload['id'])) {
            $read = $this->notifications->markRead((int) $payload['id']);

            return $this->responses->json(['success' => $read]);
        }

        return $this->responses->json([
            'success' => false,
            'error' => ['code' => AdminErrorCode::NOTIFICATION_ACTION_INVALID->value],
        ], HttpStatusCode::UNPROCESSABLE_ENTITY->value);
    }
}
