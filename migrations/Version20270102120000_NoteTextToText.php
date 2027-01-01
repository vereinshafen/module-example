<?php

namespace Vereinshafen\Example\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Type;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;

final class Version20270102120000_NoteTextToText extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $schema->getTable('example_note')
            ->modifyColumn('text', ['type' => Type::getType(Types::TEXT), 'length' => null]);
    }

    public function down(Schema $schema): void
    {
        $schema->getTable('example_note')
            ->modifyColumn('text', ['type' => Type::getType(Types::STRING), 'length' => 255]);
    }
}
