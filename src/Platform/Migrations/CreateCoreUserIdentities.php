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

namespace Lemonade\Admin\Platform\Migrations;

use Lemonade\Framework\Database\Migration\MigrationInterface;
use Lemonade\Framework\Database\Schema\Blueprint\TableBlueprint;
use Lemonade\Framework\Database\Schema\Schema;

/**
 * Creates links between external identities and local users
 */
final readonly class CreateCoreUserIdentities implements MigrationInterface
{
    /**
     * Returns a stable migration identifier
     */
    public static function identifier(): string
    {
        return '20260914170400_create_core_user_identities';
    }

    /**
     * Creates the canonical external identities table
     */
    public function up(Schema $schema): void
    {
        $schema->create('system_user_identity', static function (TableBlueprint $table): void {
            $table->id()->comment('Interni identifikator identity');
            $table->unsignedBigInteger('user_id')->comment('Lokalni uzivatel identity');
            $table->string('provider_key', 100)->comment('Technicky klic OIDC poskytovatele');
            $table->string('issuer', 255)->comment('OIDC issuer canonical identity');
            $table->string('subject', 255)->comment('OIDC subject canonical identity');
            $table->timestamps();
            $table->unique(['issuer', 'subject'], 'uq_system_user_identity_issuer_subject');
            $table->index('user_id', 'idx_system_user_identity_user');
            $table->foreign('user_id', 'fk_system_user_identity_user')
                ->references('id')
                ->on('system_user')
                ->cascadeOnDelete()
                ->restrictOnUpdate();
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->comment('Lemonade / externi identity uzivatelu');
        }, ifNotExists: true);
    }
}
