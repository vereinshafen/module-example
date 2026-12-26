# EXPERIMENTS: module-example

What the feasibility check tried and what came out of it. The code of the
experiments is deleted; every entry contains what is needed to understand and
repeat the result.

The planning of every phase reads this file, so nothing is found out
twice.

All entries below were checked on 2026-12-26 against the application
checkout `../vereinshafen` on branch `wcc/phase-45` (Symfony 7.4, PHP 8.5.14,
PHPUnit 13.5.4), with a scratch copy of the module mounted as the module by
the run line of the project CLAUDE.md.

## E1 A module test can list everything the application collects from modules, with all core modules on

- Result: confirmed
- Checked on: 2026-12-26, with PHPUnit 13.5.4
- By: experiment
- Status: valid

How it was checked:

```
// in a ModuleTestCase test, #[SkipDatabaseRollback]
self::install(['example']);
$census = new ExtensionPointCensus(new Kernel('test', false));
$census->taggedInterfaces();            // all tagged interfaces
// per interface: fresh Kernel('test', false), initializeBundles + buildContainer
// by reflection, setRemovingPasses([]), compile(), findTaggedServiceIds($tag),
// class starts with Vereinshafen\Example\
```

Observed: (tried) `new Kernel('test', false)` switches on every module of
`core-modules/` (finance, login, mass_mail, members); `TestKernel` sees only
installed modules and misses the finance interface. Seven tagged interfaces:
scheduled task, dashboard widget, list provider, menu, settings, slots (all
with an example), and `Finance\Import\FileFormatInterface` (tag
`finance.file_format`, no example yet). `modulePlaces('example')` gave public
routes `['example_about']`, one style sheet, no sources, no controllers.
`test.service_container` holds no tags (proposed, not tried); the debug
container XML also lists tags but depends on debug mode (tried).

Consequence: MOD-11 uses the plain kernel and a second fresh builder (about
one second). Each built kernel leaves a `var/cache/test-<hash>` folder in the
application checkout, as the existing tests already do.

## E2 Stored files are collected by their owner, so a `core__file` row with owner `example` proves the module stores files

- Result: confirmed
- Checked on: 2026-12-26, with PHPUnit 13.5.4
- By: experiment
- Status: valid

How it was checked:

```
$stored = $fileStorage->store('example', $file);
// row in core__file with owner=example, file under dataDir()/files/example/
$fileDownload->response($stored->getId(), 'members'); // throws FileUnavailableException
```

Observed: (tried) row and file as above; another owner is refused. Uninstall
deletes `core__file WHERE owner = <id>`. The census has no place for stored
files; the evidence through an upload of the product is proposed, not tried
as a test.

Consequence: MOD-11 covers stored files by an upload through the module that
leaves a `core__file` row with owner `example`.

## E3 A script controller in `assets/controllers/example/` is registered and delivered without registering it anywhere

- Result: confirmed
- Checked on: 2026-12-26, with PHPUnit 13.5.4
- By: experiment
- Status: valid

How it was checked:

```
assets/controllers/example/counter_controller.js
// GET /example, read script[type="importmap"], key
// /assets/example/controllers/example/counter_controller.js -> hashed URL
// GET hashed URL
```

Observed: (tried) the map holds `example--counter`; the census gives
`controllers: ["example--counter"]`; the hashed URL answers `200
text/javascript` with the file's bytes; with the module off both are empty and
the URL answers 404. `form_start(form, {attr: {'data-controller': ...}})` and
`attr` in `NoteType` survive `Core:FormRow`; an output element goes right
after the row in the template. No `controllers.json` or `importmap.php`
entry is needed. Lazy loading by `/* stimulusFetch: 'lazy' */` is proposed,
not tried.

Consequence: a test looks up the stable import map key and fetches its value,
never a hard-coded hash. Counting in a browser cannot be shown: the module
has no browser tests.

## E4 A source on another server reaches `img-src` while the module is on

- Result: confirmed
- Checked on: 2026-12-26, with PHPUnit 13.5.4
- By: experiment
- Status: valid

How it was checked:

```
composer.json: extra.vereinshafen.sources.image: ["https://vereinshafen.github.io"]
GET /example/about -> Content-Security-Policy, split on ";" then whitespace
```

Observed: (tried) module on: `img-src 'self' data: https://vereinshafen.github.io`;
module off: `/example/about` is 404 without the header, `/login` gives
`img-src 'self' data:`. `modulePlaces('example')->sources` returns
`['image' => ['https://vereinshafen.github.io']]` whether the module is on or
off.

Consequence: the off case is asserted on `/login`, not on the module's page;
the census alone does not prove the policy. The application's header parser
is private, so the module test parses the header itself (proposed, not
tried).

## E5 A note can carry one core file, refused above 1 MB before anything is stored

- Result: confirmed
- Checked on: 2026-12-26, with PHPUnit 13.5.4 on PostgreSQL 19 and MariaDB 12.3
- By: experiment
- Status: valid

How it was checked:

```
migration: ensureColumn('file_id', INTEGER, ['notnull' => false]);
  ensureIndex(['file_id'], 'idx_example__note_file');
  ensureForeignKey('core__file', ['file_id'], ['id'], 'fk_example__note_file', ['onDelete' => 'SET NULL'])
entity: #[ORM\Index(name: 'idx_example__note_file', columns: ['file_id'])],
  ManyToOne(StoredFile), JoinColumn(name: 'file_id', nullable: true, onDelete: 'SET NULL')
field: File(maxSize: '1Mi', maxSizeMessage, uploadIniSizeErrorMessage, uploadFormSizeErrorMessage)
form option: post_max_size_message
test: new UploadedFile($path, $name, 'application/octet-stream', test: true);
  $client->request($form->getMethod(), $form->getUri(), $form->getPhpValues(), ['file' => $upload]);
  $client->getInternalResponse()->getContent()   // bytes of the StreamedResponse
```

Observed: (tried) `SchemaContractTestCase` passes on both databases and
catches a missing `onDelete` or index name (not the foreign key's name);
deleting the stored file sets `file_id` to NULL. 1,048,576 bytes accepted,
1,048,577 refused with 422, no note, row or file added. `StoredFile` getters:
`getId`, `getOwner`, `getOriginalName`, `getStoredName`, `getMimeType`,
`getSize`. `FileDownload::response(int $id, string $owner)` sends
`Content-Disposition: attachment` and `nosniff`; phase 42's owner check is in
(`bbcb39c`). 403 without the right, 404 for an unknown note, missing content
or another owner's file. `CONTENT_LENGTH => '99999999999'` simulates the
post limit.

Consequence: the post limit message is an error of the root form and needs
one line in the template to show; a controller action named `file()` clashes
with `AbstractController::file()`; `Note` needs `getId()`; `GermanTexts`
ignores untranslated file names, and messages translated before the form
need `ExampleFixture::assertPageIsGerman()`.

## E6 A module adds an import format to the finance module, registered only while finance is on

- Result: confirmed
- Checked on: 2026-12-26, with PHPUnit 13.5.4
- By: experiment
- Status: valid

How it was checked:

```
FileFormatInterface: key(), label(), recognises(string $fileName, string $head),
  fits(AccountKind $kind), parse(string $path): ParsedStatement
ParsedStatement(?string $accountIdentifier, array $bookings, array $unreadable, ?StatementBalance $closing)
Intake\IncomingBooking(string $externalId, DateTimeImmutable $bookedOn, ?DateTimeImmutable $valueOn,
  int $amountCents, string $counterparty, string $counterpartyAccount, string $purpose, array $parts = [])
UnreadableEntry(int $position, string $reason, array $parameters = [], string $domain = 'finance', string $file = '')
ExampleBundle imports config/finance.yaml when 'finance' is in vereinshafen.modules.enabled
GET /finance/import?account=<id>, POST fields account and file -> 303 /finance/import/<32 hex>
```

Observed: (tried) the reader sets the translation domain from the format's
namespace (`example`) and shows an entry as `<file> #<position>`; a booking
counts as known when its external id is stored for the account, so
`FinanceTestCase::storeImportedBooking()` sets up IMP-03; without finance
there is no format service and `/example` answers 200. Pitfall: the first
format that recognises a file wins in module load order; with example loaded
before finance it took a PayPal `.csv`. `ExampleModule::optional()` returning
`['members', 'finance']` loads finance first (tried). Checking the start of
the file in `recognises()` as well is proposed, not tried.

Consequence: the label and reason keys go into `translations/example.de.yaml`;
`src/Finance/` is excluded in `config/services.yaml`; finance goes into
`optional()`.
