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

use Lemonade\Framework\Database\DatabaseDriverInterface;
use Lemonade\Framework\Database\Migration\MigrationInterface;
use Lemonade\Framework\Database\Schema\Blueprint\TableBlueprint;
use Lemonade\Framework\Database\Schema\Schema;

/**
 * Creates a system language catalog
 */
final readonly class CreateCoreLanguages implements MigrationInterface
{
    /**
     * Accepts a connection for the canonical seed language
     */
    public function __construct(
        private DatabaseDriverInterface $database,
    ) {}

    /**
     * Returns a stable migration identifier
     */
    public static function identifier(): string
    {
        return '20260914170000_create_core_languages';
    }

    /**
     * Creates a language catalog and seeds the default Czech language
     */
    public function up(Schema $schema): void
    {
        $schema->create('system_language', static function (TableBlueprint $table): void {
            $table->id()->comment('Interni identifikator jazyka');
            $table->string('code', 10)->unique()->comment('Stabilni kod jazyka');
            $table->string('name', 100)->comment('Nazev jazyka v administraci');
            $table->boolean('enabled')->comment('Urcuje dostupnost jazyka');
            $table->boolean('is_default')->comment('Urcuje vychozi jazyk systemu');
            $table->integer('sort_order')->comment('Poradi jazyka v seznamech');
            $table->timestamps();
            $table->softDeletes()->comment('Cas soft-delete zaznamu; NULL znamena existujici zaznam');
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->comment('Lemonade / katalog jazyku');
        }, ifNotExists: true);

        $now = date('Y-m-d H:i:s');
        $this->database->query(
            'INSERT IGNORE INTO system_language (code,name,enabled,is_default,sort_order,created_at,updated_at) VALUES (?,?,?,?,?,?,?)',
            ['cs', 'Čeština', 1, 1, 0, $now, $now],
        );
    }
}
