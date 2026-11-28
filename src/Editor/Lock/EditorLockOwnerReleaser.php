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

namespace Lemonade\Admin\Editor\Lock;

use Lemonade\Framework\Database\Database;

/**
 * Uvolnuje editacni zamky podle stabilni identity lokalniho uzivatele
 */
final readonly class EditorLockOwnerReleaser implements EditorLockOwnerReleaserInterface
{
    /**
     * Nastavuje databazovou hranici pro odstraneni vlastnenych zamku
     */
    public function __construct(private readonly Database $database) {}

    /**
     * Uvolnuje zamky vlastnene zadanym lokalnim uzivatelem
     */
    public function releaseOwnedByUser(int $userId): void
    {
        $this->database->transaction(fn(): int => $this->database->statement(
            'DELETE FROM admin_editor_lock WHERE owner_user_id = ?',
            [$userId],
        ));
    }
}
