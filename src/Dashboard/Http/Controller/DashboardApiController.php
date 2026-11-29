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
use Lemonade\Admin\Dashboard\Exception\DashboardWidgetApiException;
use Lemonade\Admin\Http\AdminErrorCode;
use Lemonade\Admin\Localization\AdminUiLocale;
use Lemonade\Framework\Core\Diagnostics\ExceptionLogger;
use Lemonade\Framework\Core\Http\RequestData;
use Lemonade\Framework\Http\HttpStatus as HttpStatusCode;
use Lemonade\Framework\Http\Response\Responses;
use Lemonade\Framework\Routing\UrlGenerator;
use Lemonade\Framework\View\ViewRendererInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Handles HTTP requests for the dashboard API
 */
final readonly class DashboardApiController
{
    /**
     * Configures the dependencies required for request processing
     */
    public function __construct(
        private CurrentUserProvider $currentUser,
        private DashboardWidgetApiService $widgets,
        private AdminUiLocale $locale,
        private ExceptionLogger $exceptions,
        private ViewRendererInterface $views,
        private Responses $responses,
        private UrlGenerator $urls,
    ) {}

    /**
     * Handles the dashboard step in the administration HTTP flow
     */
    public function dashboard(ServerRequestInterface $request): ResponseInterface
    {
        $locale = $this->locale->activate(null, (string) (new RequestData($request))->cookie('lemonade_locale', ''));
        $context = $this->context($locale);
        if ($context === null) {
            return $this->unauthenticated();
        }

        $dashboard = $this->widgets->dashboard($context);

        return $this->responses->json([
            ...$dashboard,
            'widgetAreaHtml' => $this->views->content('admin::dashboard.widget-area', [
                'dashboardWidgets' => $dashboard['layout'],
            ]),
        ]);
    }

    /**
     * Handles the "content" step in the administration HTTP flow
     */
    public function content(string $widgetCode, ServerRequestInterface $request): ResponseInterface
    {
        $locale = $this->locale->activate(null, (string) (new RequestData($request))->cookie('lemonade_locale', ''));
        $context = $this->context($locale);
        if ($context === null) {
            return $this->unauthenticated();
        }

        try {
            $content = $this->widgets->content($context, $widgetCode);
            $html = $content['state'] === 'ready'
                ? $this->views->content($content['contentView'], $content['viewData'])
                : '';
            $footer = $content['footer'];

            $payload = $content;
            $payload['html'] = $html;
            $payload['footer'] = $footer === null ? null : [
                ...$footer,
                'url' => $this->urls->route($footer['routeName'], $footer['routeParameters']),
            ];

            return $this->responses->json($payload);
        } catch (DashboardWidgetApiException $exception) {
            return $this->failure($exception);
        } catch (\Throwable $exception) {
            $this->exceptions->log($exception, 'dashboard-widget-content');

            return $this->responses->json([
                'success' => false,
                'error' => ['code' => AdminErrorCode::DASHBOARD_WIDGET_CONTENT_FAILED->value],
            ], HttpStatusCode::INTERNAL_SERVER_ERROR->value);
        }
    }

    /**
     * Handles the action step in the administration HTTP flow
     */
    public function action(ServerRequestInterface $request): ResponseInterface
    {
        $requestData = new RequestData($request);
        $locale = $this->locale->activate(null, (string) $requestData->cookie('lemonade_locale', ''));
        $context = $this->context($locale);
        if ($context === null) {
            return $this->unauthenticated();
        }
        $payload = $requestData->jsonPayload();
        $action = $payload['action'] ?? null;
        $widgetCode = $payload['widgetCode'] ?? null;

        try {
            if ($action === 'pin' && is_string($widgetCode)) {
                $this->widgets->pin($context, $widgetCode);
            } elseif ($action === 'unpin' && is_string($widgetCode)) {
                $this->widgets->unpin($context, $widgetCode);
            } elseif ($action === 'resize' && is_string($widgetCode) && is_string($payload['size'] ?? null)) {
                $this->widgets->resize($context, $widgetCode, $payload['size']);
            } elseif ($action === 'reorder' && is_array($payload['widgetCodes'] ?? null)) {
                $widgetCodes = [];
                foreach ($payload['widgetCodes'] as $code) {
                    if (!is_string($code)) {
                        return $this->responses->json([
                            'success' => false,
                            'error' => ['code' => AdminErrorCode::DASHBOARD_WIDGET_ORDER_INVALID->value],
                        ], HttpStatusCode::UNPROCESSABLE_ENTITY->value);
                    }
                    $widgetCodes[] = $code;
                }
                $this->widgets->reorder($context, $widgetCodes);
            } else {
                return $this->responses->json([
                    'success' => false,
                    'error' => ['code' => AdminErrorCode::DASHBOARD_WIDGET_ACTION_INVALID->value],
                ], HttpStatusCode::UNPROCESSABLE_ENTITY->value);
            }
        } catch (DashboardWidgetApiException $exception) {
            return $this->failure($exception);
        }

        $dashboard = $this->widgets->dashboard($context);

        return $this->responses->json([
            'success' => true,
            ...$dashboard,
            'widgetAreaHtml' => $this->views->content('admin::dashboard.widget-area', [
                'dashboardWidgets' => $dashboard['layout'],
            ]),
        ]);
    }

    /**
     * Handles the context step in the administration HTTP flow
     */
    private function context(string $locale): ?DashboardWidgetContext
    {
        $user = $this->currentUser->currentUser();
        if ($user !== null) {
            return DashboardWidgetContext::forLocalUser($user, $locale);
        }

        return null;
    }

    /**
     * Handles the unauthenticated step in the administration HTTP flow
     */
    private function unauthenticated(): ResponseInterface
    {
        return $this->responses->json([
            'success' => false,
            'error' => ['code' => AdminErrorCode::UNAUTHENTICATED->value],
        ], HttpStatusCode::UNAUTHORIZED->value);
    }

    /**
     * Handles the failure step in the administration HTTP flow
     */
    private function failure(DashboardWidgetApiException $exception): ResponseInterface
    {
        return $this->responses->json(['success' => false, 'error' => ['code' => $exception->errorCode()]], $exception->status());
    }
}
