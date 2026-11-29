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

use Lemonade\Admin\Audit\AuditEventPresentation;
use Lemonade\Admin\Audit\AuditEventPresentationRegistry;
use Lemonade\Admin\Icon\AdminIcon;

/**
 * Registers a localized audit presentation for shared file mutations
 */
final readonly class AdminFileAuditPresentationRegistrar
{
    /**
     * Configures the presentation audit event registry
     */
    public function __construct(private readonly AuditEventPresentationRegistry $presentations) {}

    /**
     * Assigns shared file events to corresponding translation keys and icons
     */
    public function register(): void
    {
        foreach ([
            'uploaded' => AdminIcon::PlusLg,
            'replaced' => AdminIcon::PencilSquare,
            'removed' => AdminIcon::Trash3,
            'reordered' => AdminIcon::GripVertical,
            'renamed' => AdminIcon::PencilSquare,
        ] as $event => $icon) {
            $this->presentations->register(new AuditEventPresentation(
                'system.files.' . $event,
                'admin.files.audit.events.' . $event,
                $icon,
            ));
        }
    }
}
