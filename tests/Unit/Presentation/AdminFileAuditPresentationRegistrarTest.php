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

use Lemonade\Admin\Audit\AuditEventPresentationRegistry;
use Lemonade\Admin\Icon\AdminIcon;
use Lemonade\Admin\Presentation\AdminFileAuditPresentationRegistrar;
use PHPUnit\Framework\TestCase;

/**
 * Verifies the localized audit event presentation for a shared file
 */
final class AdminFileAuditPresentationRegistrarTest extends TestCase
{
    /**
     * Registers translations and icons for all shared file mutations
     */
    public function testItRegistersAllSharedFileAuditEvents(): void
    {
        $presentations = new AuditEventPresentationRegistry();
        (new AdminFileAuditPresentationRegistrar($presentations))->register();

        self::assertSame('admin.files.audit.events.uploaded', $presentations->presentation('system.files.uploaded')?->translationKey());
        self::assertSame(AdminIcon::PencilSquare, $presentations->presentation('system.files.replaced')?->icon());
        self::assertSame('admin.files.audit.events.removed', $presentations->presentation('system.files.removed')?->translationKey());
        self::assertSame('admin.files.audit.events.renamed', $presentations->presentation('system.files.renamed')?->translationKey());
        self::assertNull($presentations->presentation('system.files.restored'));
    }
}
