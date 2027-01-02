<?php

namespace Vereinshafen\Example\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;

final class Version20270102110000_CreateNote extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $table = $schema->createTable('example_note');
        $table->addColumn('id', Types::INTEGER, ['autoincrement' => true]);
        $table->addColumn('text', Types::STRING, ['length' => 255]);
        $table->addColumn('created_at', Types::DATETIME_IMMUTABLE);
        $table->addColumn('area_id', Types::INTEGER);
        $table->setPrimaryKey(['id']);
        // No onDelete: areas are only archived
        $table->addForeignKeyConstraint('area', ['area_id'], ['id']);
    }

    public function down(Schema $schema): void
    {
        $schema->dropTable('example_note');
    }
}
