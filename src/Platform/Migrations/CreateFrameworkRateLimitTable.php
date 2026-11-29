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
 * Creates the technical buckets for the admin authentication rate limiter framework
 */
final readonly class CreateFrameworkRateLimitTable implements MigrationInterface
{
    /**
     * Returns a stable migration identifier
     */
    public static function identifier(): string
    {
        return '20261013170000_create_framework_rate_limit';
    }

    /**
     * Creates the HMAC fixed-window bucket table for the framework's rate limiter
     */
    public function up(Schema $schema): void
    {
        $schema->create('framework_rate_limit', static function (TableBlueprint $table): void {
            $table->string('scope', 100)->comment('Bezpecna diagnosticka klasifikace bucketu bez identifikatoru');
            $table->binary('key_hash', 32)->primary()->comment('HMAC identita opaque limiter key');
            $table->unsignedInteger('attempts')->comment('Pocet zaznamenanych pokusu v aktualnim fixed window');
            $table->datetime('expires_at')->comment('UTC cas konce aktualniho fixed window');
            $table->index('expires_at', 'idx_framework_rate_limit_expires_at');
            $table->engine('InnoDB');
            $table->comment('Lemonade Framework / HMAC fixed-window rate limit buckets');
        }, ifNotExists: true);
    }
}
