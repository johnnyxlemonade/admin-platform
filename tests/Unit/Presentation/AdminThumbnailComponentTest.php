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

namespace Lemonade\Admin\Tests\Unit\Presentation;

use Lemonade\Admin\Presentation\AdminThumbnailComponent;
use Lemonade\Framework\Image\Value\ImageDimensions;
use Lemonade\Framework\Image\Value\ImageFormat;
use Lemonade\Framework\Image\Value\ImageQuality;
use Lemonade\Framework\Image\Value\ImageVariantDefinition;
use Lemonade\Framework\Routing\ControllerAction;
use Lemonade\Framework\Routing\Router;
use Lemonade\Framework\Routing\UrlGenerator;
use Lemonade\Image\ImageUrlGenerator;
use Lemonade\Image\ImageVariantRegistry;
use PHPUnit\Framework\TestCase;

final class AdminThumbnailComponentTest extends TestCase
{
    public function testItBuildsAThumbnailFromRegisteredImageIdentity(): void
    {
        $thumbnail = $this->component()->image(
            fileId: 42,
            alt: 'Ada Lovelace',
            fallback: 'AL',
            size: 'compact',
            shape: 'circle',
            presentation: 'datagrid',
        );

        self::assertSame('/api/image/admin-datagrid/42', $thumbnail->url());
        self::assertSame('Ada Lovelace', $thumbnail->alt());
        self::assertSame('AL', $thumbnail->fallback());
        self::assertSame('compact', $thumbnail->size());
        self::assertSame('circle', $thumbnail->shape());
    }

    public function testItBuildsFallbackWithoutAnImageRequest(): void
    {
        $thumbnail = $this->component()->fallback(
            fallback: 'AL',
            size: 'detail',
            shape: 'rounded',
        );

        self::assertNull($thumbnail->url());
        self::assertSame('AL', $thumbnail->fallback());
        self::assertSame('detail', $thumbnail->size());
        self::assertSame('rounded', $thumbnail->shape());
    }

    /**
     * Verifies that the detailed preview uses the second shared variant
     */
    public function testItBuildsSharedThumbnailUrl(): void
    {
        $thumbnail = $this->component()->image(
            fileId: 42,
        );

        self::assertSame('/api/image/admin-thumb/42', $thumbnail->url());
    }

    private function component(): AdminThumbnailComponent
    {
        $router = new Router();
        $router->getNamed(
            'api.image.show',
            '/api/image/{variant}/{fileId}',
            ControllerAction::for('TestController', 'show'),
        );
        $variants = new ImageVariantRegistry();
        $variants->register(
            variant: 'admin-datagrid',
            definition: new ImageVariantDefinition(
                dimensions: new ImageDimensions(32, 32),
                format: ImageFormat::Webp,
                quality: ImageQuality::fromInt(82),
            ),
        );
        $variants->register(
            variant: 'admin-thumb',
            definition: new ImageVariantDefinition(
                dimensions: new ImageDimensions(160, 160),
                format: ImageFormat::Webp,
                quality: ImageQuality::fromInt(82),
            ),
        );

        return new AdminThumbnailComponent(new ImageUrlGenerator(new UrlGenerator($router), $variants));
    }
}
