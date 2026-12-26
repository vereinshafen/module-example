# ARCHITECTURE: Example module of Vereinshafen

## Overview

The module is one Symfony bundle that Vereinshafen loads from its module
folder. `ExampleModule` is its manifest: id, version, rights, mail template
and the modules it works with. The further classes each implement one extension
point of the application (the "core", namespace `Vereinshafen\Core`) or of
the members module (`Vereinshafen\Members`), with the entities, form types
and helpers they need; the application finds them through
autoconfiguration. The module keeps two tables of its own and
reaches nothing of the application except through these interfaces.

The measure for "every extension point" is what the running application
collects from modules, as its test helper `ExtensionPointCensus` reports it:
the tagged interfaces, the delivering methods of the manifest, the places
of a module (public routes, sources on other servers, style sheets, script
controllers) and stored files. Where each is shown:

| What the application collects | Component |
|---|---|
| public routes, `MenuContributorInterface`, `DashboardWidgetInterface` | Navigation and dashboard |
| manifest `rights()`, sources on other servers (`image`) | Manifest and bundle, the image shown on the public page |
| `ListProviderInterface`, style sheets, script controllers, stored files | Notes |
| manifest `mailTemplates()` | Mail |
| `ScheduledTaskInterface` (and the member form extension) | Member remarks |
| `SettingsContributorInterface`, `SlotContributorInterface` | Notice (and the section in Member remarks) |
| `Finance\Import\FileFormatInterface` (tag `finance.file_format`) | Statement format |
| `Finance\Account\AccountKindInterface` (tag `finance.account_kind`), from phase 04 | Account kind |

## Components

### Manifest and bundle

- Purpose: tell the application what the module is and load its services.
- Interface:
  - `composer.json`: package `vereinshafen/module-example`, type
    `vereinshafen-module`, `version`, `extra.vereinshafen.module` (the
    manifest class), `extra.vereinshafen.requires-core` (`^0.1`) and,
    from phase 03, `extra.vereinshafen.sources` with `image`:
    `https://vereinshafen.github.io`
  - `ExampleModule implements ModuleInterface`: id `example`, name and
    description as translation keys, `version()`, `requires()` empty,
    `optional()` `members` and, from phase 03, `finance`, the rights
    `example.use` (constant `ExampleModule::USE`) and, from phase 02,
    `example.configure` (constant `ExampleModule::CONFIGURE`, label
    "Beispielmodul einstellen", not bound to an area), the mail template
    `example.notes`
  - `ExampleBundle extends AbstractModuleBundle`: imports
    `config/members.yaml` only when `members` is in the container parameter
    `vereinshafen.modules.enabled`, and from phase 03 `config/finance.yaml`
    only when `finance` is
  - `config/services.yaml` registers everything in `src/` except the
    entities, the bundle, the manifest, `src/Member/` and, from phase 03,
    `src/Finance/`;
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
  - From phase 03, a file with a note: `example__note.file_id` (integer,
    nullable, index `idx_example__note_file`, foreign key
    `fk_example__note_file` to `core__file` with `ON DELETE SET NULL`),
    added by a third migration with `ensureColumn`, `ensureIndex` and
    `ensureForeignKey`. `Note` maps it as a nullable `ManyToOne` to
    `Vereinshafen\Core\File\StoredFile` with the same index name and
    `onDelete: 'SET NULL'`; a plain integer would fail the schema test. `NoteType` gains the optional upload field
    `file` (at most 1 MB, `maxSize: '1Mi'`, with German messages also for
    the upload limits of the server); a valid post first stores the upload
    with `FileStorage::store('example', ...)`, which writes at once, then
    the note with the stored file. The
    list shows the name of the file as a link to
    `GET /example/file/{id}` (`example_file`, right `example.use`, `id` of
    the note), which answers with `FileDownload::response()` and with 404
    for an unknown note, a note without a file and a file whose content is
    missing (`FileUnavailableException`). `NoteList` gains the column
    `file`, rendered by `templates/_file.html.twig`
  - From phase 03, the script controller `example--counter`
    (`assets/controllers/example/counter_controller.js`, registered by the
    application from the folder alone): the note form carries
    `data-controller="example--counter"` with the value `max` 255, the
    field `text` is its target `field`, and an element right after the row
    is its target `output`, which shows the German text from the page
- Depends on: core (listing, components, layout, access, file storage, script controllers)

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
    without login, shows a fixed text and, from phase 03, the image
    `https://vereinshafen.github.io/logo.svg` with a German alternative
    text; the manifest names the address under `sources`
- Depends on: Notes, core (menu, dashboard, access)

### Notice (from phase 02)

- Purpose: the examples of a settings card and of the slots of the core.
- Interface:
  - The notice is the setting `example.notice` of the core service
    `Settings` (a string, at most 255 characters; an empty text removes
    the notice)
  - `NoticeSettings implements SettingsContributorInterface`, key
    `example.notice`, right `example.configure`: the card "Beispielmodul"
    on `/system/settings` with one text field; the core wraps the card in
    its own form, checks the CSRF token and the right and calls `handle()`
    only for this card. `handle()` saves a valid text and returns true; for
    a longer text it returns false and keeps the message and the entered
    text for `render()` in the same request. The card's submit button
    carries `data-turbo="false"`, because the settings page answers a
    refused card with status 200, which Turbo does not show
  - `ExampleSlots implements SlotContributorInterface` for `core.notice`
    (the saved notice, escaped, also for a visitor who is not logged in
    and on the public page of the module; an empty string without one;
    the application leaves the slot out during setup, restore, update and
    maintenance) and `core.login` (a link to
    `example_about`)
- Depends on: Navigation and dashboard (the public page), core (settings,
  slots)

### Statement format (from phase 03)

- Purpose: the example of an import format of the finance module. Registered
  only while the finance module runs, like the member remarks. Doctrine
  loads every file below `src/` to look for entities, also while finance
  is off, so the interface of the finance module must be loadable then;
  it is, because finance is a core module whose classes are always loadable, also in
  PHPUnit.
- Interface:
  - `Finance\LinesFormat implements FileFormatInterface`, key
    `example_lines`, for bank accounts and the module's own kind `example`
  - The format: a text file in UTF-8 whose first line is
    `VEREINSHAFEN-EXAMPLE-LINES`; every further line that is not empty is
    one booking, `<id>;<YYYY-MM-DD>;<cents with sign>;<counterparty>;<purpose>`.
    `<id>` becomes the `externalId` of the booking, so a booking named
    again is known. A line with another number of fields, an empty id or one
    longer than 100 characters (the length of
    `finance__booking.external_id`), a date or an amount that cannot be
    read becomes an `UnreadableEntry`
    with its number, the line of the file with the head line as
    line 1 and empty lines counted, and a translation key of the domain
    `example`; the format names no account and no closing balance. A file
    that is not UTF-8 is refused as a whole with
    `UnreadableFileException`. The upload field of the finance module
    suggests only `.xml`, `.zip` and `.csv`, so an example file is named
    `.csv`
- Depends on: finance module (`FileFormatInterface`, `ParsedStatement`,
  `IncomingBooking`, `UnreadableEntry`, `UnreadableFileException`); from
  phase 04 `fits(string $kind)` answers true for the key `bank` of the
  application and for the key of the module's own kind

### Account kind (from phase 04)

- Purpose: the example of an account kind a module adds to the finances.
- Interface: `Finance\ExampleAccountKind implements
  Vereinshafen\Finance\Account\AccountKindInterface` (tag
  `finance.account_kind`, the application's phase 50), in `src/Finance/`
  and so loaded only while the finance module is on: `key()`
  `example` (constant `ExampleAccountKind::KEY`), `label()` "Beispielkonto",
  `translationDomain()` `example`, `identifierLabel()` and
  `identifierHelp()` with texts of the module, `checkIdentifier()` accepts
  every identifier, `importsFiles()` true
- Depends on: finance module (`AccountKindInterface`)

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
  - From phase 02, `Member\RemarkSlot implements SlotContributorInterface`
    for `members.member.detail` (context `member`, a `Vereinshafen\Members\Member\MemberView` with
    the public `id`): a section with the
    remark of that member, an empty string while it has none
  - `RemarksTask implements ScheduledTaskInterface`, key `example.remarks`,
    due once a day: dispatches `RemoveOldRemarks` to the transport `async`;
    its handler deletes every remark whose member no longer exists
- Depends on: members module (form type, events, entity `Member`, `MemberView`), core
  (background tasks)

### Migrations

- Purpose: create the tables of the module.
- Interface: classes in `migrations/`, namespace
  `Vereinshafen\Example\Migrations`, extending `AbstractOwnedMigration` of
  the core, which the application runs per module (`MigrationRunner`); one
  per table and one for the column `file_id`, written with `ensureTable`,
  `ensureColumn`, `ensureIndex` and `ensureForeignKey`, so they can run
  again
- Depends on: core (schema)

### Tests, CI and release

- Purpose: prove the module inside the application and publish it.
- Interface: `tests/` with test cases built on `ModuleTestCase`,
  `MembersTestCase`, `FinanceTestCase` (with `modules()` returning
  `finance` and `example`) and `SchemaContractTestCase` of the application; the
  shared trait `ExampleFixture` (`tests/ExampleFixture.php`) for test cases
  on `ModuleTestCase`, which each test file loads with `require_once`
  because the application does not autoload `Vereinshafen\Example\Tests`;
  the workflows `ci.yml` and `release.yml` as SPEC.md describes them. The
  tests from before the adoption are named after requirement IDs of the
  application (`UI_01`, `MOD_06`, `MOD_09`, `MEM_07`); tests added since
  are named after the IDs in REQUIREMENTS.md of this project. The test of
  MOD-11 asks the running application what it collects from modules (the
  enumeration its `tests/Support/` offers since its phase B3; the class
  `ExtensionPoints` is gone) and fails for a point the module brings
  nothing for
- Depends on: all components

## Extension to the target vision

- An example for an extension point the application gains later (MOD-08):
  the test of MOD-11 fails in the weekly CI run as soon as the application
  collects it; then a new class that implements the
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

- Nothing was tried for the adoption; the code is as it was found.
- Checked on 2026-12-24 by reading the application at its branch
  `wcc/milestone-1`, for phases 02 and 03: a module can add a settings
  card and use the core service `Settings`; `core.notice` and
  `core.login` are rendered for a visitor who is not logged in; a
  migration of a module may add a foreign key to `core__file`; a module
  can register an import format of the finance module, and neither format
  of the application claims a file with the head line of the example; the
  kernel of the tests reads `sources` from the composer.json of the
  module; `https://vereinshafen.github.io/logo.svg` is published.
  Nothing needs a change of the application.
- Tried on 2026-12-26 for phase 03 (E1 to E6 in
  `research/EXPERIMENTS.md`): `ExtensionPointCensus` of the application
  lists what it collects from modules in a module test; a script
  controller, an image source, a file with a note and an import format
  work as built.
