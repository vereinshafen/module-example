# REQUIREMENTS: Example module of Vereinshafen

One line per requirement: one checkable capability, its goal in IDEA.md, its
test level. IDs are a category prefix and a number; they never change and
are not reused.

Test levels: `unit` (checked in code), `e2e` (against the real environment
or a browser), `none` (wiring or configuration the tests around it cover),
`manual` (only what no test can judge; the user checks it).

`unit` means here a PHPUnit test that runs inside the application against a
real database, as all tests of the module do.

## Milestone 0

Adopted from the existing code. After the level each line names its proof:
the test by file and name, or `no test`.

### Module (`MOD`)

- MOD-01 The application finds the module in its module folder and it can be switched on (goal 3) [none]; test: tests/ExamplePagesTest.php: UI_01_ModuleTextsAreGerman
- MOD-02 The module works while the members module is switched off (goal 1) [none]; test: tests/ExamplePagesTest.php: UI_01_ModuleTextsAreGerman

- MOD-09 The module brings a stylesheet of its own, which the application loads (goal 1) [none]; no test

### Notes (`NOTE`)

- NOTE-01 A user can save a note and sees it in the list afterwards (goal 1) [unit]; test: tests/ExamplePagesTest.php: UI_01_ModuleTextsAreGerman

### Member remarks (`REM`)

- REM-01 With the members module switched on, the member form has the field "Bemerkung", which is saved with a new member and shown and changed when the member is edited (goal 1) [unit]; test: tests/MemberRemarkTest.php: MOD_06_FieldInTheMemberForm
- REM-02 A member form that is refused stores or changes no remark (goal 1) [unit]; test: tests/MemberRemarkTest.php: MOD_06_FieldInTheMemberForm
- REM-03 Clearing the field removes the remark (goal 1) [unit]; test: tests/MemberRemarkTest.php: MOD_06_FieldInTheMemberForm
- REM-04 Deleting a member removes its remark (goal 1) [unit]; test: tests/MemberRemarkTest.php: MEM_07_RemarkGoesWithTheMember
- REM-05 Remarks of members deleted while the module was switched off are removed by the daily background task (goal 1) [unit]; test: tests/MemberRemarkTest.php: MEM_07_RemarkGoesWithTheMember

### Data (`DATA`)

- DATA-01 The migrations create the tables of the module exactly as its entities describe them (goal 2) [unit]; test: tests/ExampleSchemaTest.php: MOD_09_MigrationsMatchEntities
- DATA-02 The module works on PostgreSQL and on MariaDB (goal 2) [none]; test: .github/workflows/ci.yml: job tests, once per database

### Texts (`UI`)

- UI-01 Every text the notes page shows, without and with a note, is German (goal 1) [unit]; test: tests/ExamplePagesTest.php: UI_01_ModuleTextsAreGerman

### Release (`REL`)

- REL-01 A version tag `vX.Y.Z` publishes `vereinshafen-example-X.Y.Z.zip` on the releases page, after the tests passed (goal 3) [manual]; no test
- REL-02 The archive holds the folder `example` without tests and workflows and carries the version of the tag in its manifest (goal 3) [manual]; no test
- REL-03 The manifest names the versions of Vereinshafen the module fits (goal 3) [none]; no test
- REL-04 The tests, the code style check and the static analysis run against the newest version of the application on every push to `main`, on every pull request and once a week (goal 2) [none]; test: .github/workflows/ci.yml

### Documentation (`DOC`)

They hold at the close of every phase, measured against what is built so
far, and belong to no single phase.

- DOC-02 README.md says how to install a release and how to run the tests, the code style check and the static analysis (goal 3) [manual]; no test

## Milestone 1

Tests for promises of the adopted code that had none. The code already
delivers them; each line is done when its test exists and passes.

### Module (`MOD`)

- MOD-03 The pages for notes and for sending them are refused to a user without the right "Beispielnotizen benutzen" (goal 1) [unit]
- MOD-04 The page `/example/about` opens without login and shows no data of the installation (goal 1) [unit]
- MOD-05 The menu shows "Beispielnotizen" with the sub entry "Notizen per Mail" to users with the right (goal 1) [unit]
- MOD-06 The dashboard card shows the number of notes and a link to the page, and nothing to a user without the right (goal 1) [unit]
- MOD-07 The command `vereinshafen:example:notes` lists the notes, newest first, with their creation time in German local time (goal 1) [unit]

### Notes (`NOTE`)

- NOTE-02 The list says that there are no notes yet while there is none (goal 1) [unit]
- NOTE-03 An empty note or one longer than 255 characters is refused with a message and not saved (goal 1) [unit]
- NOTE-04 The list shows the newest note first (goal 1) [unit]
- NOTE-05 The list can be searched by the text of the notes (goal 1) [unit]
- NOTE-06 The list can be sorted by text and by date (goal 1) [unit]

### Mail (`MAIL`)

- MAIL-01 A user can send all notes, newest first, to an address they enter, with the mail template of the module (goal 1) [unit]
- MAIL-02 A blank or invalid address is refused with a message and no mail is sent (goal 1) [unit]

### Member remarks (`REM`)

- REM-06 A remark longer than 255 characters is refused (goal 1) [unit]

### Texts (`UI`)

- UI-02 Every other text the module shows in the browser or sends by mail is German: the mail page, the public page, the dashboard card, the menu, the field in the member form, the messages of refused input and the mail (goal 1) [unit]

## Later

What the target vision in IDEA.md will need, not built yet. No test level
until a milestone takes it in.

- MOD-08 An example for each further extension point the application offers to modules
- MOD-10 Every example added later has a test
- UI-03 The module hands the messages of refused input (the notes page, the mail page) to the forms as translation keys with its own translation domain instead of finished German texts, so the application's check for missing German texts passes without an exception; users see the same German messages (affects UI-02, NOTE-03, MAIL-02)
- DOC-01 README.md names every kind of example the module holds (today it leaves out the page without login, the right, the daily background task and the stylesheet)

## Out of scope

| What | Why |
|------|-----|
| Features a club would use | non-goal: the notes and remarks only carry the examples |
| Base classes or a library for other modules | non-goal: the module is copied, not required |
| Texts in other languages than German | non-goal |
| A generator or skeleton for new modules | non-goal: a repository of its own, not created from this module |

## Coverage

| Requirement | Phase | Done |
|-------------|-------|------|
| MOD-03 | 01 | x |
| MOD-04 | 01 | x |
| MOD-05 | 01 | x |
| MOD-06 | 01 | x |
| MOD-07 | 01 | x |
| NOTE-02 | 01 | x |
| NOTE-03 | 01 | x |
| NOTE-04 | 01 | x |
| NOTE-05 | 01 | x |
| NOTE-06 | 01 | x |
| MAIL-01 | 01 | x |
| MAIL-02 | 01 | x |
| REM-06 | 01 | x |
| UI-02 | 01 | x |
