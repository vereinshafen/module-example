# EXPERIMENTS: module-example

What the feasibility check tried and what came out of it. The code of the
experiments is deleted; every entry contains what is needed to understand and
repeat the result.

The planning of every phase reads this file, so nothing is found out
twice.

## E1 `doctrine:migrations:migrate <FQCN>` accepts a module migration when the module is mounted as check-module does

- Result: confirmed
- Checked on: 2027-01-01, with Docker 29.10.2, Compose v5.8.1, core `wcc/milestone-2` at 80f1696, doctrine/migrations 3.10.0, postgres:19-alpine
- By: experiment (tried)
- Status: valid

How it was checked (from `~/.cache/vereinshafen-core`, own compose project, never the user's `vereinshafen`):

```
compose="docker compose -p <own name> -f compose.tools.yaml"
php="$compose run --rm -v $modules:/app/modules -v $MODULE:/app/modules/module php"
# modules/enabled.json holds ["example"], as check-module writes it
$php composer install --no-progress --quiet
$php bin/console doctrine:migrations:migrate --no-interaction 'Vereinshafen\Example\Migrations\Version20270101120000_CreateNote'
```

Observed: "Migrating up to ...Version20270101120000_CreateNote ... 1 migrations executed"; the status then showed 5 new ones.

Consequence: migrations are sorted by FQCN, so `Vereinshafen\Example\...` runs before the core's `Vereinshafen\Migrations\...`; "up to CreateNote" runs only that one, before any core table exists, and "latest" is the core's last migration. Harmless here (no foreign key to a core table). The test database lives on tmpfs only while the compose project is up, so all steps run in one project lifetime. Never bind-mount a single file over the real module: Docker creates an empty placeholder there.

## E2 A second migration changes `example_note.text` from VARCHAR(255) to TEXT and keeps the stored notes

- Result: confirmed
- Checked on: 2027-01-01, with the setup of E1, doctrine/dbal 4.6.0
- By: experiment (tried)
- Status: valid

How it was checked (continuing E1, a throwaway `Version20270102120000_NoteTextToText` in a copy of the module):

```
$php bin/console dbal:run-sql "INSERT INTO example_note (text, created_at) VALUES ('before second migration', now())"
$php bin/console doctrine:migrations:migrate --no-interaction
$php bin/console dbal:run-sql "SELECT id, text FROM example_note"
$php bin/console doctrine:schema:validate
```

Two forms of `up()`, both tried and both keep the note:

```
// A: Schema API, deprecated since dbal 4.5 (Table::modifyColumn)
$schema->getTable('example_note')->modifyColumn('text', ['type' => Type::getType(Types::TEXT), 'length' => null]);
// B: plain SQL, no deprecation
$this->addSql('ALTER TABLE example_note ALTER COLUMN text TYPE TEXT');
// down() of B: ALTER TABLE example_note ALTER COLUMN text TYPE VARCHAR(255)
```

Observed: column `character varying 255` before, `text` after; the select returned `1  before second migration`; with `#[ORM\Column(type: Types::TEXT)]` on `Note::$text` schema:validate printed "[OK] The database schema is in sync with the mapping files."

Consequence: dbal 4.6 has no non-deprecated way to change a column inside `up(Schema $schema)`: the in-place setters are deprecated and `Table::edit()`/`Schema::edit()` return new objects the migration cannot hand back. The core's rule "migrations use Doctrine's schema API" therefore means deprecated API (as the first migration already uses). `down()` fails when a note is longer than 255 characters. Whether PHPStan of the core flags A was not checked.
