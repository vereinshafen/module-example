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

Two parts. Phase 01: tests for promises of the adopted code that had none;
the code already delivered them. Phases 02 and 03: an example for each
extension point the application collects from modules that the module did not use yet
(slots, settings cards, file storage, import formats, sources on other
servers), so the module uses every one of them.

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
- UI-04 Every text the examples of phases 02 and 03 show is German: the settings card, the section on the page of a member, the link on the login page, the file of a note, the messages of refused input, the texts of the import format, the name of the new right and the alternative text of the image (goal 1) [unit]

### Every extension point (`MOD`)

- MOD-11 The tests of the module fail when the application collects something from modules from outside that the module has no example for: a tag by which it gathers their services, a delivering method of the module manifest, public pages, sources on other servers, style sheets, script controllers, stored files; the test takes these from the running application, which keeps no list of them (goals 1 and 2) [unit]

### Settings card (`SET`)

- SET-01 The settings page of the system shows a card "Beispielmodul" in which a user with the right "Beispielmodul einstellen" saves and clears a notice text (goal 1) [unit]
- SET-02 A user without that right does not see the card and cannot save the notice (goal 1) [unit]
- SET-03 A notice longer than 255 characters is refused with a message and not saved (goal 1) [unit]

### Slots (`SLOT`)

- SLOT-01 A saved notice appears as plain text on every page where the application shows notices of modules, also on the login page for a visitor who is not logged in; without a saved notice nothing appears (goal 1) [unit]
- SLOT-02 The login page shows a link to the public page of the module below the form (goal 1) [unit]
- SLOT-03 With the members module switched on, the page of a member shows its remark in a section of its own, and no section while the member has none (goal 1) [unit]

### Files (`FILE`)

- FILE-01 A user can attach one file to a new note; the list shows the name of the file with the note, and the link downloads the file as it was uploaded (goal 1) [unit]
- FILE-02 The download is refused to a user without the right "Beispielnotizen benutzen" (goal 1) [unit]
- FILE-03 A file larger than 1 MB is refused with a message, and neither the note nor the file is saved (goal 1) [unit]

### Import format (`IMP`)

- IMP-01 The import of account statements of the finance module reads a file in the line format of the module for a bank account and shows its bookings in the preview (goal 1) [unit]
- IMP-02 A line that cannot be read is reported in the preview with its number and a German message, and the other lines are still read (goal 1) [unit]
- IMP-04 The module works while the finance module is switched off (goal 1) [none]
- IMP-03 A booking that was imported before is recognised as known when a file names it again (goal 1) [unit]

### Account kind (`KIND`)

- KIND-01 While the finance module is switched on, the account form offers the account kind "Beispielkonto" of the module with its own name for the identifier field; an account of this kind is created and listed with that name, and it takes the line format of the module like a bank account does (goal 1) [unit]

### Sources on other servers (`SRC`)

- SRC-01 The public page of the module shows an image loaded from the homepage of the project (`https://vereinshafen.github.io`), and while the module is switched on the application allows images from that address (goal 1) [unit]

### Script controller (`CTRL`)

- CTRL-01 The form for a new note carries a script controller of the module that shows how many of the 255 characters are left, and the application delivers that script while the module is switched on (goal 1) [unit]

## Later

What the target vision in IDEA.md will need, not built yet. No test level
until a milestone takes it in.

- MOD-08 An example for each extension point the application gains after milestone 1; the test of MOD-11 names it as soon as the application collects it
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
| A replaced mail delivery | possible later (IDEA.md), documented for modules and not collected by the application; the user decided on 2026-12-24 to leave it out for now |
| An account provider (login accounts of the module) | ruled out: the application accepts account providers only from itself and its core modules (its SEC-17) |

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
| SET-01 | 02 | x |
| SET-02 | 02 | x |
| SET-03 | 02 | x |
| SLOT-01 | 02 | x |
| SLOT-02 | 02 | x |
| SLOT-03 | 02 | x |
| FILE-01 | 03 | x |
| FILE-02 | 03 | x |
| FILE-03 | 03 | x |
| IMP-01 | 03 | x |
| IMP-02 | 03 | x |
| IMP-03 | 03 | x |
| SRC-01 | 03 | x |
| CTRL-01 | 03 | x |
| IMP-04 | 03 | x |
| KIND-01 | 04 | x |
| MOD-11 | 03 | x |
| UI-04 | 03 | x |
