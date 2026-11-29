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

use Lemonade\Admin\Dashboard\Exception\DashboardWidgetApiException;
use Lemonade\Admin\Http\AdminErrorCode;
use Lemonade\Admin\Localization\ClientTranslationVersion;
use Lemonade\Framework\Http\HttpStatus as HttpStatusCode;
use Lemonade\Framework\Localization\TranslatorInterface;
use Lemonade\Framework\Routing\Router;

/**
 * Provides data for dashboard widgets
 */
final readonly class DashboardWidgetApiService
{
    /**
     * Configures the services for the dashboard API
     */
    public function __construct(
        private DashboardWidgetResolver $widgets,
        private DashboardWidgetAccessPolicy $access,
        private DashboardLayoutService $layout,
        private TranslatorInterface $translator,
        private ClientTranslationVersion $translationVersions,
        private Router $router,
    ) {}

    /**
     * Returns the layout, catalog, and translations for available widgets
     *
     * @return array{layout:list<array<string, mixed>>,catalog:list<array<string, mixed>>,translationResources:list<array{namespace:string,source:string,versions:array<string,string>}>}
     */
    public function dashboard(DashboardWidgetContext $context): array
    {
        $layout = $this->layoutForContext($context);
        $resolvedByCode = [];
        foreach ($layout as $widget) {
            $resolvedByCode[$widget->registration()->definition()->code()] = $widget;
        }

        $catalog = [];
        foreach ($this->widgets->all() as $registration) {
            $definition = $registration->definition();
            if (!$this->access->canView($definition)) {
                continue;
            }
            $resolved = $resolvedByCode[$definition->code()] ?? null;
            $presentation = $definition->presentation();
            $catalog[] = [
                'code' => $definition->code(),
                'translationGroup' => $presentation->translationGroup(),
                'titleKey' => $presentation->titleKey(),
                'title' => $this->translator->get($presentation->titleKey()),
                'descriptionKey' => $presentation->descriptionKey(),
                'icon' => $presentation->icon()?->value,
                'pinned' => $resolved !== null,
                'managed' => false,
            ];
        }

        return [
            'layout' => array_map(fn(DashboardResolvedWidget $widget): array => $this->layoutItem($widget), $layout),
            'catalog' => $catalog,
            'translationResources' => $this->translationResources($layout, $catalog),
        ];
    }

    /**
     * Returns the content of the attached and available widgets
     *
     * @return array{code:string,translationGroup:string,state:string,contentView:string,emptyMessageKey:string|null,viewData:array<string,mixed>,footer:array{labelKey:string,routeName:string,routeParameters:array<string,bool|float|int|string|null>}|null}
     */
    public function content(DashboardWidgetContext $context, string $widgetCode): array
    {
        $registration = $this->widgets->registration($widgetCode);
        if ($registration === null) {
            throw new DashboardWidgetApiException(
                AdminErrorCode::DASHBOARD_WIDGET_NOT_FOUND,
                HttpStatusCode::NOT_FOUND,
            );
        }
        if (!$this->access->canView($registration->definition())) {
            throw new DashboardWidgetApiException(
                AdminErrorCode::DASHBOARD_WIDGET_FORBIDDEN,
                HttpStatusCode::FORBIDDEN,
            );
        }
        if ($this->resolvedWidget($context, $widgetCode) === null) {
            throw new DashboardWidgetApiException(
                AdminErrorCode::DASHBOARD_WIDGET_NOT_PINNED,
                HttpStatusCode::FORBIDDEN,
            );
        }

        $content = $registration->provider()->load($context, $registration->definition());
        $footer = $content->footerAction();

        $presentation = $registration->definition()->presentation();

        return [
            'code' => $widgetCode,
            'translationGroup' => $presentation->translationGroup(),
            'state' => $content->state()->value,
            'contentView' => $presentation->contentView(),
            'emptyMessageKey' => $presentation->emptyMessageKey(),
            'viewData' => $content->viewData(),
            'footer' => $footer === null ? null : [
                'labelKey' => $footer->labelKey(),
                'routeName' => $footer->routeName(),
                'routeParameters' => $footer->routeParameters(),
            ],
        ];
    }

    /**
     * Attaches the available widget to the end of the layout
     */
    public function pin(DashboardWidgetContext $context, string $widgetCode): void
    {
        try {
            $this->layout->pin($context, $widgetCode, $this->nextPosition($context));
        } catch (\InvalidArgumentException) {
            throw new DashboardWidgetApiException(
                AdminErrorCode::DASHBOARD_WIDGET_NOT_AVAILABLE,
                HttpStatusCode::NOT_FOUND,
            );
        }
    }

    /**
     * Removes the pinned widget from the layout
     */
    public function unpin(DashboardWidgetContext $context, string $widgetCode): void
    {
        $widget = $this->resolvedWidget($context, $widgetCode);
        if ($widget === null) {
            throw new DashboardWidgetApiException(
                AdminErrorCode::DASHBOARD_WIDGET_NOT_PINNED,
                HttpStatusCode::UNPROCESSABLE_ENTITY,
            );
        }
        $this->layout->unpin($context, $widgetCode);
    }

    /**
     * Saves the new order of attached widgets
     *
     * @param list<string> $widgetCodes
     */
    public function reorder(DashboardWidgetContext $context, array $widgetCodes): void
    {
        try {
            $this->layout->reorder($context, $widgetCodes);
        } catch (\InvalidArgumentException) {
            throw new DashboardWidgetApiException(
                AdminErrorCode::DASHBOARD_WIDGET_ORDER_INVALID,
                HttpStatusCode::UNPROCESSABLE_ENTITY,
            );
        }
    }

    /**
     * Changes the size of attached widgets
     */
    public function resize(DashboardWidgetContext $context, string $widgetCode, string $size): void
    {
        $resolved = $this->resolvedWidget($context, $widgetCode);
        if ($resolved === null) {
            throw new DashboardWidgetApiException(
                AdminErrorCode::DASHBOARD_WIDGET_NOT_PINNED,
                HttpStatusCode::UNPROCESSABLE_ENTITY,
            );
        }
        $widgetSize = DashboardWidgetSize::tryFrom($size);
        if ($widgetSize === null) {
            throw new DashboardWidgetApiException(
                AdminErrorCode::DASHBOARD_WIDGET_SIZE_INVALID,
                HttpStatusCode::UNPROCESSABLE_ENTITY,
            );
        }

        try {
            $this->layout->updateSize($context, $widgetCode, $widgetSize);
        } catch (\InvalidArgumentException) {
            throw new DashboardWidgetApiException(
                AdminErrorCode::DASHBOARD_WIDGET_SIZE_INVALID,
                HttpStatusCode::UNPROCESSABLE_ENTITY,
            );
        }
    }

    /**
     * Returns the next available position in the layout
     */
    private function nextPosition(DashboardWidgetContext $context): int
    {
        $layout = $this->layoutForContext($context);
        if ($layout === []) {
            return 0;
        }

        return max(array_map(static fn(DashboardResolvedWidget $widget): int => $widget->position(), $layout)) + 1;
    }

    /**
     * Returns the bound widget based on its code
     */
    private function resolvedWidget(DashboardWidgetContext $context, string $widgetCode): DashboardResolvedWidget|null
    {
        foreach ($this->layoutForContext($context) as $widget) {
            if ($widget->registration()->definition()->code() === $widgetCode) {
                return $widget;
            }
        }

        return null;
    }

    /**
     * Returns the layout available for the context
     *
     * @return list<DashboardResolvedWidget>
     */
    private function layoutForContext(DashboardWidgetContext $context): array
    {
        return $this->layout->forContext($context);
    }

    /**
     * Converts a pinned widget into data for the dashboard API
     *
     * @return array<string, mixed>
     */
    private function layoutItem(DashboardResolvedWidget $widget): array
    {
        $definition = $widget->registration()->definition();
        $presentation = $definition->presentation();
        $layout = $definition->layout();

        return [
            'code' => $definition->code(),
            'translationGroup' => $presentation->translationGroup(),
            'titleKey' => $presentation->titleKey(),
            'title' => $this->translator->get($presentation->titleKey()),
            'icon' => $presentation->icon()?->value,
            'size' => $widget->size()->value,
            'supportedSizes' => array_map(static fn(DashboardWidgetSize $size): string => $size->value, $layout->supportedSizes()),
            'membership' => 'personal',
            'managed' => false,
            'protection' => null,
            'removable' => true,
            'skeleton' => $presentation->skeleton()->value,
            'position' => $widget->position(),
            'contentEndpoint' => $this->router->url('admin.api.dashboard.widget', ['widgetCode' => $definition->code()]),
        ];
    }

    /**
     * Returns the client-side translation resources required for widgets
     *
     * @param list<DashboardResolvedWidget> $layout
     * @param list<array<string,mixed>> $catalog
     * @return list<array{namespace:string,source:string,versions:array<string,string>}>
     */
    private function translationResources(array $layout, array $catalog): array
    {
        $groups = [];
        foreach ($layout as $widget) {
            $groups[$widget->registration()->definition()->presentation()->translationGroup()] = true;
        }
        foreach ($catalog as $widget) {
            $group = $widget['translationGroup'] ?? null;
            if (is_string($group)) {
                $groups[$group] = true;
            }
        }
        ksort($groups);

        return array_map(
            fn(string $group): array => [
                'namespace' => $group,
                'source' => $this->router->url('admin.resources.i18n', ['group' => $group]) . '?locale={locale}&v={version}',
                'versions' => $this->translationVersions->versions($group),
            ],
            array_keys($groups),
        );
    }
}
