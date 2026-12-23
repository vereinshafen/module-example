# ARCHITECTURE: Example module of Vereinshafen

## Overview

The module is one Symfony bundle that Vereinshafen loads from its module
folder. `ExampleModule` is its manifest: id, version, right, mail template
and the modules it works with. The further classes each implement one extension
point of the application (the "core", namespace `Vereinshafen\Core`) or of
the members module (`Vereinshafen\Members`), with the entities, form types
and helpers they need; the application finds them through
autoconfiguration. The module keeps two tables of its own and
reaches nothing of the application except through these interfaces.

## Components

### Manifest and bundle

- Purpose: tell the application what the module is and load its services.
- Interface:
  - `composer.json`: package `vereinshafen/module-example`, type
    `vereinshafen-module`, `version`, `extra.vereinshafen.module` (the
    manifest class) and `extra.vereinshafen.requires-core` (`^0.1`)
  - `ExampleModule implements ModuleInterface`: id `example`, name and
    description as translation keys, `version()`, `requires()` empty,
    `optional()` `members`, the right `example.use` (constant
    `ExampleModule::USE`), the mail template `example.notes`
  - `ExampleBundle extends AbstractModuleBundle`: imports
    `config/members.yaml` only when `members` is in the container parameter
    `vereinshafen.modules.enabled`
  - `config/services.yaml` registers everything in `src/` except the
    entities, the bundle, the manifest and `src/Member/`;
    `config/routes.yaml` loads the three controllers, which the application
    mounts under `/example`
  - The version stands in two places, `composer.json` and
    `ExampleModule::version()`; the release workflow writes the version of
    the tag into both inside the archive
- Depends on: core (module system)

### Notes

- Purpose: the example of a page with a form, a list and a table.
- Interface:
  - Entity `Note` in table `example__note`: `id` (integer, generated),
    `text` (string, 255), `created_at` (immutable date and time, set on
    creation)
  - `GET|POST /example` (`example_index`, right `example.use`): the form
    `NoteType` (field `text`, required, at most 255 characters) above the
    list. A valid post stores the note, flashes a success message and
    redirects with 303; an invalid one answers 422
  - `NoteList implements ListProviderInterface`, name `example.notes`,
    right `example.use`: columns `text` (searchable, sortable) and
    `createdAt` (sortable), newest first, with an empty state; rendered by
    the core component `Core:DataList`
  - `assets/styles.css`: the styles of the module
- Depends on: core (listing, components, layout, access)

### Mail

- Purpose: the example of a mail template and of sending with the mail
  service of the application.
- Interface:
  - Mail template `example.notes` with subject and body in `mail/`,
    placeholders `count` and `notes`
  - `GET|POST /example/mail` (`example_mail`, right `example.use`): the
    form `NoteMailType` (field `recipient`, required). A valid address
    sends the template through `MailService::sendTemplate` with all notes,
    newest first, one per line, then redirects with 303; a blank or invalid
    address answers 422 and sends nothing
- Depends on: Notes, core (mail)

### Navigation and dashboard

- Purpose: the examples of a menu entry, a dashboard card and a public
  page.
- Interface:
  - `ExampleMenu implements MenuContributorInterface`: the entry to
    `example_index` with the sub entry to `example_mail`, both with the
    right `example.use`
  - `DashboardCard implements DashboardWidgetInterface`, key
    `example.notes`, size card, in the default set: the number of notes and
    a link to the page; renders nothing without the right `example.use`
  - `GET /example/about` (`example_about`, route option `public`): open
    without login, shows a fixed text
- Depends on: Notes, core (menu, dashboard, access)

### Command

- Purpose: the example of a console command.
- Interface: `vereinshafen:example:notes` prints a table of all notes,
  newest first, with the creation time in the time zone Europe/Berlin as
  `dd.mm.yyyy hh:mm`
- Depends on: Notes

### Member remarks

- Purpose: the example of extending another module: a field in its form,
  reacting to its events, a background task. Loaded only while the members
  module is switched on.
- Interface:
  - Entity `Remark` in table `example__remark`: `member_id` (integer,
    primary key, a plain number without a foreign key, because the table of
    the members module may be absent), `text` (string, 255)
  - `RemarkFormExtension` adds the unmapped field `example_remark` (at most
    255 characters) to `MemberType` and reads the form option `member_id`.
    When the whole form is valid, it hands the text to `RemarkCarrier`
  - `RemarkListener` on `MemberSaved`, only when the carrier holds a text
    for that member, so only after a valid member form: stores, changes or, for an empty
    text, removes the remark of that member; on `MemberDeleted`: removes
    the remark
  - `RemarksTask implements ScheduledTaskInterface`, key `example.remarks`,
    due once a day: dispatches `RemoveOldRemarks` to the transport `async`;
    its handler deletes every remark whose member no longer exists
- Depends on: members module (form type, events, entity `Member`), core
  (background tasks)

### Migrations

- Purpose: create the tables of the module.
- Interface: classes in `migrations/`, namespace
  `Vereinshafen\Example\Migrations`, extending `AbstractOwnedMigration` of
  the core, which the application runs per module (`MigrationRunner`); one
  per table, written with `ensureTable` and `ensureColumn` so they can run
  again
- Depends on: core (schema)

### Tests, CI and release

- Purpose: prove the module inside the application and publish it.
- Interface: `tests/` with test cases built on `ModuleTestCase`,
  `MembersTestCase` and `SchemaContractTestCase` of the application; the
  shared trait `ExampleFixture` (`tests/ExampleFixture.php`) for test cases
  on `ModuleTestCase`, which each test file loads with `require_once`
  because the application does not autoload `Vereinshafen\Example\Tests`;
  the workflows `ci.yml` and `release.yml` as SPEC.md describes them. The
  tests from before the adoption are named after requirement IDs of the
  application (`UI_01`, `MOD_06`, `MOD_09`, `MEM_07`); tests added since
  are named after the IDs in REQUIREMENTS.md of this project
- Depends on: all components

## Extension to the target vision

- An example for a further extension point: a new class that implements the
  interface of the application, registered by the existing
  `config/services.yaml`, with its texts in `translations/example.de.yaml`
  and its test in `tests/`. The application does not change; in the
  module, a page also needs its line in `config/routes.yaml`, a right or
  mail template its entry in `ExampleModule`, and an entity its place in
  the exclude list of `config/services.yaml`.
- An example that builds on a further module: a folder of its own under
  `src/` like `src/Member/`, a configuration file imported by
  `ExampleBundle` only while that module is switched on, and the module
  named in `ExampleModule::optional()`.
- A test for every example: a further test case on the test support classes
  of the application.

## Verified assumptions

- none: nothing was tried for the adoption; the code is as it was found.
