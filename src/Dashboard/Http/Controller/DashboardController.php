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

namespace Lemonade\Admin\Dashboard\Http\Controller;

use Lemonade\Admin\Auth\CurrentUserProvider;
use Lemonade\Admin\Dashboard\DashboardWidgetApiService;
use Lemonade\Admin\Dashboard\DashboardWidgetContext;
use Lemonade\Admin\Localization\AdminUiLocale;
use Lemonade\Admin\Presentation\AdminPageRenderer;
use Lemonade\Framework\Localization\TranslatorInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Handles HTTP requests for the dashboard
 */
final readonly class DashboardController
{
    /**
     * Configures the dependencies required for request processing
     */
    public function __construct(
        private CurrentUserProvider $currentUser,
        private DashboardWidgetApiService $widgets,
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
        $user = $this->currentUser->currentUser();
        $context = $user === null ? null : DashboardWidgetContext::forLocalUser($user, $locale);
        $dashboard = $context === null ? ['layout' => [], 'translationResources' => []] : $this->widgets->dashboard($context);

        return $this->pages->render('admin::dashboard', [
            'title' => $this->translator->get('admin.dashboard.title'),
            'locale' => $locale,
            'dashboardWidgets' => $dashboard['layout'],
            'widgetTranslationResources' => $dashboard['translationResources'],
        ]);
    }
}
