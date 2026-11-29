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

use Lemonade\Framework\Core\Context\ApplicationContext;
use Lemonade\Framework\Filesystem\Contract\DirectoryManagerInterface;

/**
 * Persists installation completion in the writable storage shared by HTTP and CLI processes
 */
final readonly class InstallationCompletion
{
    private string $path;

    public function __construct(ApplicationContext $context, private DirectoryManagerInterface $files)
    {
        $this->path = $context->resolveWritablePath('installation/completed');
    }

    /**
     * Reads the marker afresh so long-running workers observe changes made by other processes
     */
    public function isInstalled(): bool
    {
        clearstatcache(true, $this->path);

        return is_file($this->path);
    }

    /**
     * Atomically publishes the completion marker after initial setup or legacy adoption
     */
    public function markInstalled(): void
    {
        $this->files->write($this->path, "completed\n", 0600);
    }
}
