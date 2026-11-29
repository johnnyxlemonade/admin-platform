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

namespace Lemonade\Admin\Install;

use Closure;
use Lemonade\Admin\Assets\AdminAssetManifest;
use Lemonade\Admin\Authorization\PermissionSyncService;
use Lemonade\Admin\System\Users\Models\UserRoleModel;
use Lemonade\Admin\System\Users\Services\UserService;
use Lemonade\Framework\Container\ContainerInterface;
use Lemonade\Framework\Core\Context\ApplicationContext;
use Lemonade\Framework\Database\Connection\DatabaseConfig;
use Lemonade\Framework\Database\Database;
use Lemonade\Framework\Database\Migration\MigrationRegistry;
use Lemonade\Framework\Database\Migration\MigrationRunner;
use Lemonade\Framework\Database\Migration\MigrationStateRepository;
use Lemonade\Framework\Database\Schema\Schema;
use Lemonade\Framework\Filesystem\Filesystem;
use Lemonade\Framework\Session\Contract\SessionInterface;
use Throwable;

/**
 * Runs installation and upgrade steps and manages the transition to normal operation
 */
final readonly class InstallationService implements InstallationStateInterface
{
    private const string SESSION_AUTHORIZED_AT = 'install.install.authorized_at';
    private const string SESSION_COMPLETED_STEPS = 'install.install.completed_steps';
    private const int AUTHORIZATION_TTL = 600;
    private const string LOCK_FILE = 'cache/installer.lock';

    public function __construct(
        private ContainerInterface $container,
        private ApplicationContext $context,
        private DatabaseConfig $databaseConfig,
        private DatabaseConfigurationValidator $databaseConfiguration,
        private MigrationRegistry $migrations,
        private Filesystem $filesystem,
        private SessionInterface $session,
        private AdminAssetManifest $assets,
        private InstallationCompletion $completion,
    ) {}

    /**
     * Restores a missing completion marker when the configured database already has an active root
     */
    public function isInstalled(): bool
    {
        if ($this->completion->isInstalled()) {
            return true;
        }

        return $this->locked(function (): bool {
            if ($this->completion->isInstalled()) {
                return true;
            }
            if (!$this->databaseConfiguration->isValid($this->databaseConfig) || $this->probeActiveRoot() !== true) {
                return false;
            }

            $this->completion->markInstalled();

            return true;
        });
    }

    public function adoptExistingInstallation(): void
    {
        if (!$this->isInstalled()) {
            throw new \RuntimeException('An active root account is required to adopt an existing installation.');
        }
    }

    /**
     * Creates a replacement root account for a completed installation that has lost its last active root
     */
    public function recoverRoot(string $email, string $password): void
    {
        $this->locked(function () use ($email, $password): void {
            if (!$this->completion->isInstalled() || $this->hasActiveRoot()) {
                throw new \RuntimeException('Recovery requires a completed installation without an active root account.');
            }
            $this->createActiveRoot($email, $password);
        });
    }

    /**
     * Verifies that root creation produced an active account before reporting success
     */
    private function createActiveRoot(string $email, string $password): void
    {
        $this->users()->createInitialRoot($email, $password);
        if (!$this->hasActiveRoot()) {
            throw new \RuntimeException('users.validation.email_taken');
        }
    }

    /**
     * Reports live database connectivity, user table readability and active root status
     *
     * @return array{databaseConnected:bool,databaseSchema:bool,rootAccount:bool}
     */
    public function state(): array
    {
        if ($this->databaseConfigurationError() !== null) {
            return ['databaseConnected' => false, 'databaseSchema' => false, 'rootAccount' => false];
        }

        $activeRoot = $this->probeActiveRoot();
        if ($activeRoot !== null) {
            return ['databaseConnected' => true, 'databaseSchema' => true, 'rootAccount' => $activeRoot];
        }

        try {
            $this->database()->select('SELECT 1 FROM system_user LIMIT 1');

            return ['databaseConnected' => true, 'databaseSchema' => true, 'rootAccount' => false];
        } catch (Throwable) {
            // The connection probe distinguishes an unavailable database from a missing user table
        }

        try {
            $this->database()->select('SELECT 1');

            return ['databaseConnected' => true, 'databaseSchema' => false, 'rootAccount' => false];
        } catch (Throwable) {
            return ['databaseConnected' => false, 'databaseSchema' => false, 'rootAccount' => false];
        }
    }

    /**
     * Returns null when the connection or schema cannot serve the root lookup yet
     */
    private function probeActiveRoot(): ?bool
    {
        try {
            return $this->hasActiveRoot();
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Checks for an active user assigned to the canonical root super-admin role
     */
    private function hasActiveRoot(): bool
    {
        return $this->database()->select(
            'SELECT 1 FROM system_user u INNER JOIN system_user_role ur ON ur.user_id = u.id INNER JOIN system_role r ON r.id = ur.role_id WHERE u.active = 1 AND u.deleted_at IS NULL AND r.code = ? AND r.is_super_admin = 1 AND r.deleted_at IS NULL LIMIT 1',
            ['root'],
        ) !== [];
    }

    /**
     * Authorizes subsequent installer steps in the current session for ten minutes
     */
    public function authorizeInstall(): void
    {
        $this->session->set(self::SESSION_AUTHORIZED_AT, time());
    }

    public function installIsAuthorized(): bool
    {
        $authorizedAt = $this->session->get(self::SESSION_AUTHORIZED_AT);

        return is_int($authorizedAt) && $authorizedAt >= time() - self::AUTHORIZATION_TTL;
    }

    /**
     * Clears the session authorization and step history after the workflow finishes
     */
    public function clearInstallState(): void
    {
        $this->session->remove(self::SESSION_AUTHORIZED_AT);
        $this->session->remove(self::SESSION_COMPLETED_STEPS);
    }

    /**
     * Returns the recognized steps recorded in the current session
     *
     * @return list<InstallStep>
     */
    public function completedSteps(): array
    {
        $stored = $this->session->get(self::SESSION_COMPLETED_STEPS, []);
        if (!is_array($stored)) {
            return [];
        }

        $steps = [];
        foreach ($stored as $value) {
            if (!is_string($value)) {
                continue;
            }
            $step = InstallStep::tryFrom($value);
            if ($step !== null) {
                $steps[] = $step;
            }
        }

        return array_values(array_unique($steps, SORT_REGULAR));
    }

    /**
     * Checks the PHP environment, database connection, writable storage and required assets
     *
     * @return array{
     *     ready: bool,
     *     checks: list<array{key: string, ok: bool, status: string, detail: string}>,
     * }
     */
    public function preflight(): array
    {
        $checks = [];
        $checks[] = $this->check('php', version_compare(PHP_VERSION, '8.3.0', '>=') && version_compare(PHP_VERSION, '8.6.0', '<'), 'install.installErrors.php');
        foreach (['fileinfo', 'mbstring', 'pdo', 'pdo_mysql'] as $extension) {
            $checks[] = $this->check('extension.' . $extension, extension_loaded($extension), 'install.installErrors.extension.' . $extension);
        }

        $databaseConfigurationError = $this->databaseConfigurationError();
        $checks[] = $this->check(
            'database.configuration',
            $databaseConfigurationError === null,
            $databaseConfigurationError ?? '',
        );
        if ($databaseConfigurationError !== null) {
            $checks[] = $this->check(
                'database.connection',
                false,
                'install.installErrors.database_skipped',
                'skipped',
            );
        } else {
            try {
                $this->database()->select('SELECT 1');
                $checks[] = $this->check('database.connection', true, '');
            } catch (Throwable $exception) {
                $checks[] = $this->check('database.connection', false, $this->safeError($exception));
            }
        }

        $storage = $this->context->storagePath();
        $cache = $this->context->resolveCachePath();
        $storageWritable = is_dir($storage) ? is_writable($storage) : is_writable(dirname($storage));
        $cacheWritable = is_dir($cache) ? is_writable($cache) : $storageWritable;
        $checks[] = $this->check('storage', $storageWritable, 'install.installErrors.storage');
        $checks[] = $this->check('cache', $cacheWritable, 'install.installErrors.cache');

        $checks[] = $this->check('vendor', is_file($this->context->path('vendor/autoload.php')), 'install.installErrors.vendor');
        $checks[] = $this->check('assets.admin_css', $this->assets->hasStyles('admin') && $this->assets->hasStyles('vendor'), 'install.installErrors.assets.admin_css');
        $checks[] = $this->check('assets.admin_js', $this->assets->hasScript('admin'), 'install.installErrors.assets.admin_js');

        return [
            'ready' => array_reduce($checks, static fn(bool $ready, array $check): bool => $ready && $check['ok'], true),
            'checks' => $checks,
        ];
    }

    /**
     * Runs one step under the installer lock and writes the completion marker on a successful initial root step
     *
     * @return array{
     *     step: InstallStep,
     *     status: InstallStepStatus,
     *     messageKey: string,
     *     nextStep: InstallStep|null,
     *     rootCreated: bool,
     * }
     */
    public function executeStep(InstallStep $step, bool $initialInstall, ?string $email = null, ?string $password = null): array
    {
        $preflight = $this->preflight();
        if (!$preflight['ready']) {
            foreach ($preflight['checks'] as $check) {
                if (!$check['ok']) {
                    return $this->result($step, InstallStepStatus::Error, $check['detail']);
                }
            }
        }

        try {
            return $this->locked(function () use ($step, $initialInstall, $email, $password): array {
                if ($initialInstall && $this->completion->isInstalled()) {
                    return $this->result($step, InstallStepStatus::Error, 'install.installErrors.already_installed');
                }
                if ($step !== InstallStep::Root && $this->isCompleted($step)) {
                    return $this->result($step, InstallStepStatus::Skipped, 'install.installSteps.skipped', $this->nextStepFor($step, $initialInstall));
                }
                if (!$this->priorStepsCompleted($step)) {
                    return $this->result($step, InstallStepStatus::Error, 'install.installErrors.step_order');
                }

                if ($step === InstallStep::Root && !$initialInstall) {
                    return $this->result($step, InstallStepStatus::Skipped, 'install.installSteps.skipped');
                }
                if ($step === InstallStep::Root && ($email === null || $password === null)) {
                    return $this->result($step, InstallStepStatus::Error, 'install.installErrors.credentials');
                }

                if ($step === InstallStep::Root) {
                    if ($this->hasActiveRoot()) {
                        return $this->result($step, InstallStepStatus::Error, 'install.installErrors.already_installed');
                    }
                    $this->createActiveRoot((string) $email, (string) $password);
                    $this->completion->markInstalled();
                    $this->markCompleted($step);

                    return $this->result(
                        $step,
                        InstallStepStatus::Success,
                        'install.install.result.success',
                        $this->nextStepFor($step, $initialInstall),
                        true,
                    );
                }

                switch ($step) {
                    case InstallStep::Database:
                        (new MigrationRunner($this->migrations, $this->migrationState(), $this->schema()))->migrate();
                        break;
                    case InstallStep::Permissions:
                        if ($initialInstall) {
                            $this->roles()->ensureCanonicalSystemRoles();
                        }
                        $this->permissions()->sync();
                        break;
                }
                $this->markCompleted($step);

                return $this->result(
                    $step,
                    InstallStepStatus::Success,
                    'install.install.result.success',
                    $this->nextStepFor($step, $initialInstall),
                    false,
                );
            });
        } catch (Throwable $exception) {
            return $this->result($step, InstallStepStatus::Error, $this->safeError($exception));
        }
    }

    /**
     * Runs migrations and permission sync, then creates the first root account for an initial installation
     *
     * @return array{
     *     success: bool,
     *     steps: list<array{key: string, ok: bool, error: string}>,
     *     rootCreated: bool,
     * }
     */
    public function run(bool $initialInstall, ?string $email = null, ?string $password = null): array
    {
        $preflight = $this->preflight();
        $steps = [];
        foreach ($preflight['checks'] as $check) {
            $steps[] = ['key' => 'preflight.' . $check['key'], 'ok' => $check['ok'], 'error' => $check['ok'] ? '' : $check['detail']];
        }
        if (!$preflight['ready']) {
            return ['success' => false, 'steps' => $steps, 'rootCreated' => false];
        }
        $rootCreated = false;
        foreach ([InstallStep::Database, InstallStep::Permissions] as $step) {
            $result = $this->executeStep($step, $initialInstall);
            $steps[] = $this->stepRecord($result);
            if ($result['status'] === InstallStepStatus::Error) {
                return ['success' => false, 'steps' => $steps, 'rootCreated' => false];
            }
        }
        if ($initialInstall) {
            $result = $this->executeStep(InstallStep::Root, true, $email, $password);
            $steps[] = $this->stepRecord($result);
            $rootCreated = $result['rootCreated'];
            if ($result['status'] === InstallStepStatus::Error) {
                return ['success' => false, 'steps' => $steps, 'rootCreated' => false];
            }
        } else {
            $steps[] = ['key' => InstallStep::Root->value, 'ok' => true, 'error' => 'install.installSteps.skipped'];
        }

        $this->clearInstallState();

        return ['success' => true, 'steps' => $steps, 'rootCreated' => $rootCreated];
    }

    /**
     * Builds the progress display from the current session and skips root creation during upgrades
     *
     * @return list<array{step:string,status:InstallStepStatus,messageKey:string}>
     */
    public function stepStates(bool $initialInstall): array
    {
        $completed = $this->completedSteps();
        $states = [];
        foreach (InstallStep::pipeline() as $step) {
            if ($step === InstallStep::Root && !$initialInstall) {
                $status = InstallStepStatus::Skipped;
            } elseif (in_array($step, $completed, true)) {
                $status = InstallStepStatus::Success;
            } else {
                $status = InstallStepStatus::Pending;
            }
            $states[] = ['step' => $step->value, 'status' => $status, 'messageKey' => ''];
        }

        return $states;
    }

    /**
     * @param array{
     *     step: InstallStep,
     *     status: InstallStepStatus,
     *     messageKey: string,
     *     nextStep: InstallStep|null,
     *     rootCreated: bool,
     * } $result
     * @return array{key:string,ok:bool,error:string}
     */
    private function stepRecord(array $result): array
    {
        return [
            'key' => $result['step']->value,
            'ok' => $result['status'] !== InstallStepStatus::Error,
            'error' => $result['status'] === InstallStepStatus::Error ? $result['messageKey'] : '',
        ];
    }

    /**
     * @return array{
     *     step: InstallStep,
     *     status: InstallStepStatus,
     *     messageKey: string,
     *     nextStep: InstallStep|null,
     *     rootCreated: bool,
     * }
     */
    private function result(InstallStep $step, InstallStepStatus $status, string $messageKey, ?InstallStep $nextStep = null, bool $rootCreated = false): array
    {
        return ['step' => $step, 'status' => $status, 'messageKey' => $messageKey, 'nextStep' => $nextStep, 'rootCreated' => $rootCreated];
    }

    private function isCompleted(InstallStep $step): bool
    {
        return in_array($step, $this->completedSteps(), true);
    }

    private function priorStepsCompleted(InstallStep $step): bool
    {
        $completed = $this->completedSteps();
        foreach (InstallStep::pipeline() as $candidate) {
            if ($candidate === $step) {
                return true;
            }
            if (!in_array($candidate, $completed, true)) {
                return false;
            }
        }

        return true;
    }

    private function nextStepFor(InstallStep $step, bool $initialInstall): ?InstallStep
    {
        $next = $step->next();
        if (!$initialInstall && $next === InstallStep::Root) {
            return null;
        }

        return $next;
    }

    private function markCompleted(InstallStep $step): void
    {
        $steps = $this->completedSteps();
        if (!in_array($step, $steps, true)) {
            $steps[] = $step;
        }
        $this->session->set(self::SESSION_COMPLETED_STEPS, array_map(static fn(InstallStep $item): string => $item->value, $steps));
    }

    /**
     * @return array{key:string,ok:bool,status:string,detail:string}
     */
    private function check(string $key, bool $ok, string $detail, string $status = 'success'): array
    {
        return ['key' => $key, 'ok' => $ok, 'status' => $status === 'skipped' ? 'skipped' : ($ok ? 'success' : 'error'), 'detail' => $detail];
    }

    private function databaseConfigurationError(): ?string
    {
        $errorCode = $this->databaseConfiguration->errorCode($this->databaseConfig);

        if ($errorCode !== null) {
            return 'install.installErrors.database_' . $errorCode;
        }

        return null;
    }

    private function database(): Database
    {
        return $this->container->get(Database::class);
    }

    private function migrationState(): MigrationStateRepository
    {
        return $this->container->get(MigrationStateRepository::class);
    }

    private function schema(): Schema
    {
        return $this->container->get(Schema::class);
    }

    private function permissions(): PermissionSyncService
    {
        return $this->container->get(PermissionSyncService::class);
    }

    private function users(): UserService
    {
        return $this->container->get(UserService::class);
    }

    private function roles(): UserRoleModel
    {
        return $this->container->get(UserRoleModel::class);
    }

    /**
     * Serializes installation, adoption and root recovery against the same storage lock
     *
     * @template T
     * @param Closure(): T $action
     * @return T
     */
    private function locked(Closure $action): mixed
    {
        return $this->filesystem->lock($this->context->storagePath(self::LOCK_FILE), $action);
    }

    /**
     * Redacts connection details and credentials before reporting an installer failure
     */
    private function safeError(Throwable $exception): string
    {
        $message = trim($exception->getMessage());
        if ($message === '') {
            return 'install.installErrors.operation_failed';
        }
        foreach (['users.validation.email_taken', 'users.validation.email_invalid', 'users.validation.password_min_length'] as $key) {
            if (str_contains($message, $key)) {
                return $key;
            }
        }
        if (preg_match('/(?:mysql:|pgsql:|sqlite:|dsn\s*[=:]|sqlstate\[|database connection failed)/i', $message) === 1) {
            return 'install.installErrors.database';
        }

        return preg_replace('/(password|passwd|pwd|secret|token)\s*[=:]\s*[^\s,;]+/i', '$1=[redacted]', $message) ?? 'install.installErrors.operation_failed';
    }
}
