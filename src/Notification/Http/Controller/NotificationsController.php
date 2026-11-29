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

use Lemonade\Admin\Localization\AdminUiLocale;
use Lemonade\Admin\Notification\NotificationInboxPagination;
use Lemonade\Admin\Notification\NotificationService;
use Lemonade\Admin\Presentation\AdminPageRenderer;
use Lemonade\Framework\Localization\TranslatorInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Handles HTTP requests for notifications
 */
final readonly class NotificationsController
{
    /**
     * Configures the dependencies required for request processing
     */
    public function __construct(
        private NotificationService $notifications,
        private AdminUiLocale $locale,
        private TranslatorInterface $translator,
        private AdminPageRenderer $pages,
    ) {}

    /**
     * Retrieves or renders the data required by the administrative page
     */
    public function index(ServerRequestInterface $request): ResponseInterface
    {
        $locale = $this->locale->activate(null, (string) (new \Lemonade\Framework\Core\Http\RequestData($request))->cookie('lemonade_locale', ''));

        return $this->pages->render('admin::notifications', [
            'title' => $this->translator->get('admin.notifications.title'),
            'notifications' => $this->notifications->inbox(1, NotificationInboxPagination::PER_PAGE),
            'inboxPerPage' => NotificationInboxPagination::PER_PAGE,
            'locale' => $locale,
        ]);
    }
}
