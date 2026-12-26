<?php

namespace Vereinshafen\Example\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use Vereinshafen\Core\Schema\AbstractOwnedMigration;

final class Version20261226000000 extends AbstractOwnedMigration
{
    public function up(Schema $schema): void
    {
        $this->ensureTable($schema, 'example__note', function ($table): void {
            $this->ensureColumn($table, 'file_id', Types::INTEGER, ['notnull' => false]);
            $this->ensureIndex($table, ['file_id'], 'idx_example__note_file');
            $this->ensureForeignKey($table, 'core__file', ['file_id'], ['id'], 'fk_example__note_file', ['onDelete' => 'SET NULL']);
        });
    }

    public function down(Schema $schema): void
    {
        $table = $schema->getTable('example__note');
        if ($table->hasForeignKey('fk_example__note_file')) {
            $table->removeForeignKey('fk_example__note_file');
        }
        $this->dropIndexIfExists($table, 'idx_example__note_file');
        $this->dropColumnIfExists($table, 'file_id');
    }
}
