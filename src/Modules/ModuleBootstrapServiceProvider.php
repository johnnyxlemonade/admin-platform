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

namespace Lemonade\Admin\Modules;

use Lemonade\Admin\AdminServiceProvider;
use Lemonade\Admin\Audit\AuditEventPresentationRegistry;
use Lemonade\Admin\Audit\CoreAuditEventServiceProvider;
use Lemonade\Admin\Authorization\CoreAuthorizationServiceProvider;
use Lemonade\Admin\Authorization\PermissionCatalogRegistry;
use Lemonade\Admin\Editor\AdminEditorServiceProvider;
use Lemonade\Admin\Identity\CoreIdentityServiceProvider;
use Lemonade\Admin\Module\AdminModuleRegistry;
use Lemonade\Admin\Module\AdminModuleTransportServiceProvider;
use Lemonade\Admin\Module\Contract\AdminModuleDefinitionInterface;
use Lemonade\Admin\Module\Contract\AdminModuleFileCapabilitiesInterface;
use Lemonade\Admin\Modules\Catalog\ModuleCatalog;
use Lemonade\Admin\Modules\Manifest\ModuleManifestInterface;
use Lemonade\Admin\Modules\Migration\ModuleMigrationManifestInterface;
use Lemonade\Admin\Notification\AdminNotificationServiceProvider;
use Lemonade\Admin\Presentation\AdminFileUsageRegistry;
use Lemonade\Admin\System\SystemModuleServiceProvider;
use Lemonade\Framework\Container\ContainerBuilderInterface;
use Lemonade\Framework\Container\ContainerInterface;
use Lemonade\Framework\Core\BootableServiceProviderInterface;
use Lemonade\Framework\Core\DefinitionServiceProviderInterface;
use Lemonade\Framework\Core\DependentServiceProviderInterface;
use Lemonade\Framework\Core\ServiceProviderInterface;
use Lemonade\Framework\Database\Migration\MigrationRegistry;

/**
 * Loads all modules available in the Composer installation
 */
final class ModuleBootstrapServiceProvider implements DefinitionServiceProviderInterface, DependentServiceProviderInterface, BootableServiceProviderInterface
{
    /** @var list<BootableServiceProviderInterface> */
    private array $bootableProviders = [];

    /**
     * Configures the manifest directory for a single application bootstrap
     */
    public function __construct(private readonly ModuleCatalog $catalog) {}

    /**
     * Specifies the Admin providers that prepare the module registry before bootstrap
     *
     * @return list<class-string>
     */
    public static function requires(): array
    {
        return [
            CoreIdentityServiceProvider::class,
            CoreAuditEventServiceProvider::class,
            CoreModuleServiceProvider::class,
            CoreAuthorizationServiceProvider::class,
            AdminServiceProvider::class,
            AdminModuleTransportServiceProvider::class,
            AdminEditorServiceProvider::class,
            AdminNotificationServiceProvider::class,
            SystemModuleServiceProvider::class,
        ];
    }

    /**
     * Loads the catalog and registers active manifest providers
     */
    public function register(ContainerBuilderInterface $builder): void
    {
        foreach ($this->catalog->all() as $module) {
            $this->registerProvider($builder, $module->manifest());
        }
    }

    /**
     * Launches the runtime contributions of bootable provider services after the container is frozen
     */
    public function boot(ContainerInterface $container): void
    {
        $this->registerManifestAdminContributions($container);
        $this->registerModuleMigrations($container->get(MigrationRegistry::class));

        foreach ($this->bootableProviders as $provider) {
            $provider->boot($container);
        }

        $this->registerModuleFileCapabilities($container);
    }

    /**
     * Records the basic Admin metadata declared directly by discovered manifests
     */
    private function registerManifestAdminContributions(ContainerInterface $container): void
    {
        foreach ($this->catalog->all() as $module) {
            $manifest = $module->manifest();
            if (!$manifest instanceof AdminModuleDefinitionInterface) {
                continue;
            }

            $container->get(AdminModuleRegistry::class)->register($manifest);
            $container->get(PermissionCatalogRegistry::class)->register(...$manifest->permissionDefinitions());
            $container->get(AuditEventPresentationRegistry::class)->registerModuleDefinition($manifest);
        }
    }

    /**
     * Attaches the migrations for the available module to the standard global lifecycle
     */
    private function registerModuleMigrations(MigrationRegistry $migrations): void
    {
        foreach ($this->catalog->all() as $module) {
            $manifest = $module->manifest();
            if (!$manifest instanceof ModuleMigrationManifestInterface) {
                continue;
            }

            foreach ($manifest->migrations() as $migration) {
                $migrations->register($migration);
            }
        }
    }

    /**
     * Verifies the runtime provider manifest and registers its definitions in the container
     */
    private function registerProvider(ContainerBuilderInterface $builder, ModuleManifestInterface $manifest): void
    {
        $providerClass = $manifest->runtimeProvider();
        $provider = new $providerClass();

        if (!$provider instanceof ServiceProviderInterface) {
            throw new \LogicException(sprintf(
                'Module provider "%s" for module "%s" must implement %s.',
                $providerClass,
                $manifest->code(),
                ServiceProviderInterface::class,
            ));
        }

        $provider->register($builder);

        if ($provider instanceof BootableServiceProviderInterface) {
            $this->bootableProviders[] = $provider;
        }
    }

    /**
     * Registers internal file usages developed from the active Admin module declaration
     */
    private function registerModuleFileCapabilities(ContainerInterface $container): void
    {
        $usages = $container->get(AdminFileUsageRegistry::class);
        foreach ($container->get(AdminModuleRegistry::class)->registeredWithoutLoading() as $definition) {
            if (!$definition instanceof AdminModuleFileCapabilitiesInterface) {
                continue;
            }

            $usages->registerCapabilities($definition->code(), $definition->fileCapabilities());
        }
    }
}
