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

namespace Lemonade\Admin\Cms\Content;

use Closure;
use Lemonade\Cms\Content\CmsContentDefinition;
use Lemonade\Cms\Content\CmsContentLifecycle;
use Lemonade\Cms\Content\CmsDomainMapping;
use Lemonade\Cms\Content\Models\CmsContentModel;
use Lemonade\Cms\Routing\Cms\CmsRouteReservationService;
use Lemonade\Framework\Container\ContainerBuilderInterface;
use Lemonade\Framework\Container\ContainerInterface;
use Lemonade\Framework\Database\Database;
use Lemonade\Framework\Support\Slug\Slugger;

/**
 * Registers the standard scoped persistence and lifecycle services of one Admin CMS module
 *
 * @template T of object
 */
final readonly class CmsContentModuleRegistration
{
    /**
     * @var class-string<T>
     */
    private string $dataClass;

    /**
     * @var Closure(): CmsContentDefinition
     */
    private Closure $definitionFactory;

    /**
     * @param non-empty-string $definitionService
     * @param non-empty-string $contentModelService
     * @param non-empty-string $lifecycleService
     * @param class-string<T> $dataClass
     * @param Closure(): CmsContentDefinition $definitionFactory
     */
    public function __construct(
        private string $definitionService,
        private string $contentModelService,
        private string $lifecycleService,
        string $dataClass,
        Closure $definitionFactory,
    ) {
        $this->dataClass = $dataClass;
        $this->definitionFactory = $definitionFactory;
    }

    public function registerScoped(ContainerBuilderInterface $container): void
    {
        $definitionService = $this->definitionService;
        $contentModelService = $this->contentModelService;
        $dataClass = $this->dataClass;

        $container->scoped($definitionService, $this->definitionFactory);
        $container->scoped(
            $contentModelService,
            static fn(ContainerInterface $container): CmsContentModel => new CmsContentModel(
                $container->get(Database::class),
                $container->get($definitionService),
            ),
        );
        $container->scoped(
            $this->lifecycleService,
            static fn(ContainerInterface $container): CmsContentLifecycle => new CmsContentLifecycle(
                $container->get($definitionService),
                $container->get($contentModelService),
                new CmsDomainMapping($dataClass),
                $container->get(CmsRouteReservationService::class),
                $container->get(Slugger::class),
                $container->get(CmsAdminRuntime::class),
            ),
        );
    }
}
