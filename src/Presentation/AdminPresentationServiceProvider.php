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

namespace Lemonade\Admin\Presentation;

use Lemonade\Admin\AdminServiceProvider;
use Lemonade\Admin\Http\AdminResponseFactory;
use Lemonade\Admin\Http\Controller\AdminErrorController;
use Lemonade\Admin\Http\Controller\TranslationResourceController;
use Lemonade\Admin\Navigation\Http\Controller\NavigationTranslationController;
use Lemonade\Admin\Presentation\Http\Controller\AdminFileUploadController;
use Lemonade\Admin\Presentation\Routing\AdminFileUploadRouteRegistrar;
use Lemonade\Admin\Routing\AdminErrorRouteRegistrar;
use Lemonade\Admin\Routing\AdminRouteRegistrar;
use Lemonade\Admin\Routing\AdminRouteRegistrarRegistry;
use Lemonade\Framework\Container\ContainerBuilderInterface;
use Lemonade\Framework\Container\ContainerInterface;
use Lemonade\Framework\Core\BootableServiceProviderInterface;
use Lemonade\Framework\Core\DependentServiceProviderInterface;
use Lemonade\Framework\Core\ServiceProviderInterface;
use Lemonade\Framework\Image\Value\ImageDimensions;
use Lemonade\Framework\Image\Value\ImageFormat;
use Lemonade\Framework\Image\Value\ImageQuality;
use Lemonade\Framework\Image\Value\ImageScalePolicy;
use Lemonade\Framework\Image\Value\ImageVariantDefinition;
use Lemonade\Framework\Image\Value\ImageVariantMode;
use Lemonade\Framework\Localization\TranslationResourceRegistry;
use Lemonade\Framework\View\ViewResourceRegistry;
use Lemonade\Image\Contract\ImageAssetResolverInterface;
use Lemonade\Image\ImageVariantRegistry;

/**
 * Registers shared rendering, responses, and administrative presentation resources
 */
final readonly class AdminPresentationServiceProvider implements ServiceProviderInterface, DependentServiceProviderInterface, BootableServiceProviderInterface
{
    /**
     * Defines the shared infrastructure required for the admin presentation
     *
     * @return list<class-string>
     */
    public static function requires(): array
    {
        return [AdminServiceProvider::class];
    }

    /**
     * Registers presentation services, controllers, routes, and resource roots
     */
    public function register(ContainerBuilderInterface $container): void
    {
        $container->transient(ImageAssetResolverInterface::class, AdminFileImageAssetResolver::class);
        $container->scoped(AdminPageRenderer::class, AdminPageRenderer::class);
        $container->scoped(AdminResponseFactory::class, AdminResponseFactory::class);
        $container->scoped(AdminErrorController::class, AdminErrorController::class);
        $container->scoped(NavigationTranslationController::class, NavigationTranslationController::class);
        $container->scoped(TranslationResourceController::class, TranslationResourceController::class);
        $container->scoped(AdminFileUploadController::class, AdminFileUploadController::class);
    }

    /**
     * Registers presentation runtime contributions after container freeze
     */
    public function boot(ContainerInterface $container): void
    {
        $variants = $container->get(ImageVariantRegistry::class);

        // Compact square thumbnail for tables and lists
        $variants->register(
            variant: 'admin-datagrid',
            definition: new ImageVariantDefinition(
                dimensions: new ImageDimensions(width: 36, height: 36),
                format: ImageFormat::Webp,
                quality: ImageQuality::fromInt(value: 82),
            ),
        );

        // General-purpose thumbnail for media pickers and other compact views
        $variants->register(
            variant: 'admin-thumb',
            definition: new ImageVariantDefinition(
                dimensions: new ImageDimensions(width: 160, height: 160),
                format: ImageFormat::Webp,
                quality: ImageQuality::fromInt(value: 82),
            ),
        );

        // Larger Admin preview without upscaling smaller originals
        $variants->register(
            variant: 'admin-preview',
            definition: new ImageVariantDefinition(
                dimensions: new ImageDimensions(width: 960, height: 540),
                format: ImageFormat::Webp,
                quality: ImageQuality::fromInt(value: 85),
                mode: ImageVariantMode::Contain,
                scalePolicy: ImageScalePolicy::DownscaleOnly,
            ),
        );

        $container->get(AdminRouteRegistrarRegistry::class)->register($container->get(AdminRouteRegistrar::class));
        $container->get(AdminRouteRegistrarRegistry::class)->register($container->get(AdminErrorRouteRegistrar::class));
        $container->get(AdminRouteRegistrarRegistry::class)->register($container->get(AdminFileUploadRouteRegistrar::class));
        $container->get(AdminFileAuditPresentationRegistrar::class)->register();
        $container->get(TranslationResourceRegistry::class)->register(dirname(__DIR__) . '/Resources/lang', 'admin');
        $container->get(ViewResourceRegistry::class)->register('admin', dirname(__DIR__) . '/Resources/views');
    }
}
