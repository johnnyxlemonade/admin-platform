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

namespace Lemonade\Admin\Tests\Unit\Modules;

use Lemonade\Admin\Audit\AuditEventDefinition;
use Lemonade\Admin\Audit\AuditEventPresentationRegistry;
use Lemonade\Admin\Authorization\PermissionCatalogRegistry;
use Lemonade\Admin\Authorization\PermissionDefinition;
use Lemonade\Admin\Icon\AdminIcon;
use Lemonade\Admin\Module\AdminModuleMetadata;
use Lemonade\Admin\Module\AdminModuleRegistry;
use Lemonade\Admin\Module\AdminNavigationGroup;
use Lemonade\Admin\Module\Contract\AdminModuleDefinitionInterface;
use Lemonade\Admin\Module\Contract\AdminModuleFileCapabilitiesInterface;
use Lemonade\Admin\Modules\Catalog\AvailableModule;
use Lemonade\Admin\Modules\Catalog\ModuleCatalog;
use Lemonade\Admin\Modules\Manifest\ModuleManifestDefinition;
use Lemonade\Admin\Modules\Manifest\ModuleManifestInterface;
use Lemonade\Admin\Modules\Migration\ModuleMigrationManifestInterface;
use Lemonade\Admin\Modules\ModuleBootstrapServiceProvider;
use Lemonade\Admin\Navigation\AdminNavigationGroupRegistry;
use Lemonade\Admin\Presentation\AdminFileCapabilities;
use Lemonade\Admin\Presentation\AdminFileUsageRegistry;
use Lemonade\Framework\Container\Container;
use Lemonade\Framework\Container\ContainerBuilderInterface;
use Lemonade\Framework\Container\ContainerInterface;
use Lemonade\Framework\Container\Exception\ContainerFrozenException;
use Lemonade\Framework\Core\BootableServiceProviderInterface;
use Lemonade\Framework\Core\DependentServiceProviderInterface;
use Lemonade\Framework\Core\ServiceProviderInterface;
use Lemonade\Framework\Database\Migration\MigrationInterface;
use Lemonade\Framework\Database\Migration\MigrationRegistry;
use Lemonade\Framework\Database\Schema\Schema;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionProperty;

/**
 * Verifies the lifecycle of providers discovered through module manifests
 */
final class ModuleBootstrapServiceProviderTest extends TestCase
{
    /**
     * Deletes fixture events for providers before each verification
     */
    protected function setUp(): void
    {
        ModuleBootstrapEvents::$events = [];
    }

    /**
     * Preserves the discovery order during registration and boot, and rejects definitions after freezing
     */
    public function testManifestProvidersRegisterBeforeFreezeAndBootInDiscoveryOrder(): void
    {
        $container = $this->container();
        $provider = new ModuleBootstrapServiceProvider($this->catalog(
            new ModuleBootstrapManifest('first', FirstBootableManifestProvider::class),
            new ModuleBootstrapManifest('middle', NonBootableManifestProvider::class),
            new ModuleBootstrapManifest('last', LastBootableManifestProvider::class),
        ));

        $provider->register($container);

        self::assertSame(['register.first', 'register.middle', 'register.last'], ModuleBootstrapEvents::$events);

        $container->freeze();
        $provider->boot($container);

        self::assertSame([
            'register.first',
            'register.middle',
            'register.last',
            'boot.first.frozen',
            'boot.last.frozen',
            'boot.last.binding_rejected',
        ], ModuleBootstrapEvents::$events);
    }

    /**
     * Documents that manifest provider requirements are evaluated only within the package boundary
     */
    public function testManifestProviderDependenciesAreNotResolvedAcrossThePackageBoundary(): void
    {
        $container = $this->container();
        $provider = new ModuleBootstrapServiceProvider($this->catalog(
            new ModuleBootstrapManifest('dependent', PackageBoundaryDependentManifestProvider::class),
        ));

        $provider->register($container);
        $container->freeze();
        $provider->boot($container);

        self::assertSame(['register.dependent', 'boot.dependent'], ModuleBootstrapEvents::$events);
    }

    /**
     * Registers basic Admin contributions directly from the canonical manifest
     */
    public function testAdminManifestContributesMetadataPermissionsAuditAndFiles(): void
    {
        $container = $this->container();
        $adminModules = new AdminModuleRegistry(new AdminNavigationGroupRegistry());
        $permissions = new PermissionCatalogRegistry();
        $audit = new AuditEventPresentationRegistry();
        $fileUsages = new AdminFileUsageRegistry();
        $container->instance(AdminModuleRegistry::class, $adminModules);
        $container->instance(PermissionCatalogRegistry::class, $permissions);
        $container->instance(AuditEventPresentationRegistry::class, $audit);
        $container->instance(AdminFileUsageRegistry::class, $fileUsages);
        $provider = new ModuleBootstrapServiceProvider($this->catalog(new AdminManifestFixture()));

        $provider->register($container);
        $container->freeze();
        $provider->boot($container);

        self::assertSame('test.admin', $adminModules->definition('test.admin')->code());
        self::assertNotNull($permissions->definition('test.admin.view'));
        self::assertNotNull($audit->presentation('test.admin.updated'));
        self::assertTrue($fileUsages->require('test.admin', 'gallery')->sortable());
    }

    /**
     * Registers the Composer module migrations in the standard global registry
     */
    public function testAvailableModuleMigrationsJoinTheGlobalRegistry(): void
    {
        $container = $this->container();
        $provider = new ModuleBootstrapServiceProvider($this->catalog(new MigratingManifestFixture()));

        $provider->register($container);
        $container->freeze();
        $provider->boot($container);

        self::assertSame([FixtureModuleMigration::identifier()], $container->get(MigrationRegistry::class)->identifiers());
    }

    /**
     * Prepares a container with a standard migration registry
     */
    private function container(): Container
    {
        $container = new Container();
        $container->instance(MigrationRegistry::class, new MigrationRegistry($container));

        return $container;
    }

    /**
     * Creates a catalog with precisely defined manifests without using Composer discovery
     */
    private function catalog(ModuleManifestInterface ...$manifests): ModuleCatalog
    {
        $reflection = new ReflectionClass(ModuleCatalog::class);
        $catalog = $reflection->newInstanceWithoutConstructor();
        $modulesProperty = new ReflectionProperty(ModuleCatalog::class, 'modules');
        $modulesProperty->setValue($catalog, array_map(
            static fn(ModuleManifestInterface $manifest): AvailableModule => new AvailableModule(
                manifest: $manifest,
                packageName: 'test/package',
                version: '1.0.0',
                description: 'Test module',
            ),
            $manifests,
        ));

        return $catalog;
    }
}

/**
 * Maintains the order of lifecycle events for fixture provider manifest providers
 */
final class ModuleBootstrapEvents
{
    /** @var list<string> */
    public static array $events = [];
}

/**
 * Declares a fixture manifest with the specified runtime provider
 */
final class ModuleBootstrapManifest extends ModuleManifestDefinition
{
    /**
     * Configures the fixture module and its provider
     *
     * @param class-string<ServiceProviderInterface> $provider
     */
    public function __construct(string $code, string $provider)
    {
        parent::__construct($code, $provider);
    }
}

/**
 * Declares all automatic Admin contributions for the bootstrap test
 */
final class AdminManifestFixture extends ModuleManifestDefinition implements AdminModuleDefinitionInterface, AdminModuleFileCapabilitiesInterface
{
    /**
     * Sets the canonical identity and an empty runtime provider
     */
    public function __construct()
    {
        parent::__construct('test.admin', NonBootableManifestProvider::class);
    }

    /**
     * Returns the Admin metadata fixture for the module
     */
    public function adminMetadata(): AdminModuleMetadata
    {
        return new AdminModuleMetadata(
            'test.admin.name',
            AdminIcon::JournalText,
            AdminNavigationGroup::Cms,
            1,
            'test-admin',
        );
    }

    /**
     * Returns the single permission fixture module view
     */
    public function permissionDefinitions(): array
    {
        return [new PermissionDefinition('test.admin.view', 'test.admin', 'test.admin.permissions.view')];
    }

    /**
     * Returns a single audit presentation fixture for the module
     */
    public function auditEventDefinitions(): array
    {
        return [new AuditEventDefinition('updated', 'test.admin.audit.updated')];
    }

    /**
     * Enables only the real, tested gallery capability
     */
    public function fileCapabilities(): AdminFileCapabilities
    {
        return new AdminFileCapabilities(gallery: true);
    }
}

/**
 * Declares a module with migration registered using the standard runner
 */
final class MigratingManifestFixture extends ModuleManifestDefinition implements ModuleMigrationManifestInterface
{
    /**
     * Sets the identity of the migration fixture module
     */
    public function __construct()
    {
        parent::__construct('test.migrating', NonBootableManifestProvider::class);
    }

    /**
     * Returns a single migration fixture
     */
    public function migrations(): array
    {
        return [FixtureModuleMigration::class];
    }
}

/**
 * Represents a modular migration within a standard global registry
 */
final readonly class FixtureModuleMigration implements MigrationInterface
{
    /**
     * Returns a stable migration fixture identifier
     */
    public static function identifier(): string
    {
        return '20261021000000_fixture_module_migration';
    }

    /**
     * Does not perform schema changes outside of the registration verification process
     */
    public function up(Schema $schema): void {}
}

/**
 * Registers and boots the first fixture manifest provider
 */
final class FirstBootableManifestProvider implements ServiceProviderInterface, BootableServiceProviderInterface
{
    /**
     * Records the registration of the first fixture providers
     */
    public function register(ContainerBuilderInterface $container): void
    {
        unset($container);
        ModuleBootstrapEvents::$events[] = 'register.first';
    }

    /**
     * Verifies that the freeze functionality is enabled before the first fixture provider is booted
     */
    public function boot(ContainerInterface $container): void
    {
        self::assertFrozen($container, 'boot.first.frozen');
    }

    /**
     * Successfully records the achievement of the framework freeze boundary
     */
    private static function assertFrozen(ContainerInterface $container, string $event): void
    {
        if ($container instanceof ContainerBuilderInterface && $container->isFrozen()) {
            ModuleBootstrapEvents::$events[] = $event;
        }
    }
}

/**
 * Provides a boot method without a lifecycle contract
 */
final class NonBootableManifestProvider implements ServiceProviderInterface
{
    /**
     * Records the registration of non-bootable fixture providers
     */
    public function register(ContainerBuilderInterface $container): void
    {
        unset($container);
        ModuleBootstrapEvents::$events[] = 'register.middle';
    }

    /**
     * Records an invalid boot if the bootstrap is called unintentionally
     */
    public function boot(ContainerInterface $container): void
    {
        unset($container);
        ModuleBootstrapEvents::$events[] = 'boot.middle';
    }
}

/**
 * Verifies that the bootable provider cannot add a definition after a freeze
 */
final class LastBootableManifestProvider implements ServiceProviderInterface, BootableServiceProviderInterface
{
    /**
     * Records the registration of the last fixture providers
     */
    public function register(ContainerBuilderInterface $container): void
    {
        unset($container);
        ModuleBootstrapEvents::$events[] = 'register.last';
    }

    /**
     * Records the freeze and verifies the rejection of a late container definition
     */
    public function boot(ContainerInterface $container): void
    {
        if (!$container instanceof ContainerBuilderInterface || !$container->isFrozen()) {
            return;
        }

        ModuleBootstrapEvents::$events[] = 'boot.last.frozen';

        try {
            $container->singleton(ModuleBootstrapLateBinding::class, ModuleBootstrapLateBinding::class);
        } catch (ContainerFrozenException) {
            ModuleBootstrapEvents::$events[] = 'boot.last.binding_rejected';
        }
    }
}

/**
 * Prohibits late definition of fixture providers
 */
final class ModuleBootstrapLateBinding {}

/**
 * Declares an unsupported dependency outside the list of manifest providers
 */
final class PackageBoundaryDependentManifestProvider implements ServiceProviderInterface, BootableServiceProviderInterface, DependentServiceProviderInterface
{
    /**
     * Declares a dependency that the module bootstrap does not currently pass to the global planner
     *
     * @return list<class-string>
     */
    public static function requires(): array
    {
        return [PackageBoundaryDependencyProvider::class];
    }

    /**
     * Records the registration of providers with dependencies outside the package boundary
     */
    public function register(ContainerBuilderInterface $container): void
    {
        unset($container);
        ModuleBootstrapEvents::$events[] = 'register.dependent';
    }

    /**
     * Records the boot of providers with dependencies outside the package boundary
     */
    public function boot(ContainerInterface $container): void
    {
        unset($container);
        ModuleBootstrapEvents::$events[] = 'boot.dependent';
    }
}

/**
 * Represents a provider for dependencies that are required but cannot be satisfied through standard package management
 */
final class PackageBoundaryDependencyProvider implements ServiceProviderInterface
{
    /**
     * Records the registration of dependency providers if the planner assigns them
     */
    public function register(ContainerBuilderInterface $container): void
    {
        unset($container);
        ModuleBootstrapEvents::$events[] = 'register.dependency';
    }
}
