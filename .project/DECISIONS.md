# DECISIONS

Every decision Claude takes without asking, and every assumption, is recorded
here, as long as it holds. Newest entries first.

Format:

```
## 2026-12-26 Upgrade to wcc 0.54.0

- Type: approval
- Phase: upgrade
- What: project files brought from wcc 0.53.1 to 0.54.0: only the version line; rules and documents already match the templates
- Why: the skills of the installed version search for these keys and rules
- Cost of change: low

## 2026-12-26 Upgrade to wcc 0.53.1

- Type: approval
- Phase: upgrade
- What: project files brought from wcc 0.53.0 to 0.53.1: only the version line; rules and documents already match the templates
- Why: the skills of the installed version search for these keys and rules
- Cost of change: low

## 2026-12-25 Upgrade to wcc 0.53.0

- Type: approval
- Phase: upgrade
- What: project files brought from wcc 0.51.0 to 0.53.0: the rule that a phase looks up single entries with `wcc list` and `wcc show` instead of reading the planning documents
- Why: the skills of the installed version search for these keys and rules
- Cost of change: low

## 2026-12-25 Upgrade to wcc 0.51.0

- Type: approval
- Phase: upgrade
- What: project files brought from wcc 0.49.0 to 0.51.0: only the version line; rules and documents already match the templates
- Why: the skills of the installed version search for these keys and rules
- Cost of change: low

## 2026-12-25 Upgrade to wcc 0.49.0

- Type: approval
- Phase: upgrade
- What: project files brought from wcc 0.48.0 to 0.49.0: only the version line, no entry of the catalogue and no rule of the template asked for more
- Why: the skills of the installed version search for these keys and rules
- Cost of change: low

## 2026-12-25 Upgrade to wcc 0.48.0

- Type: approval
- Phase: upgrade
- What: project files brought from wcc 0.47.1 to 0.48.0: only the version line; a checkout of the module makes nothing outside its folder, so it needs no "Checkout cleanup"
- Why: the skills of the installed version search for these keys and rules
- Cost of change: low

## <date> <short title>

- Type: decision | assumption | change | approval
- Phase: idea | spec | phase <id> | change | feedback | upgrade
- What: <one sentence>
- Why: <one sentence>
- Cost of change: low | medium | high
- Replaces: <date> <title of the earlier entry>   (only if it replaces one)
```

The cost is high when a later change needs a migration or breaks something
others already use: data schema, file and save formats, public URLs and
interfaces, authentication. Claude never takes such decisions alone. They are
taken with the approval of the spec or by an answer from the user.

An entry that revokes or changes an earlier one states in full what holds
now, names the earlier entry under `Replaces:`, and the earlier entry is
deleted, so this file holds only what is valid.

Keep entries short and their titles telling: phases find the entries
they need by their titles and do not read this file in full. Details belong
in ARCHITECTURE.md or the plan.

<!-- Entries follow below this line, newest first. -->

## 2026-12-26 An account kind as a further example, on the application's changed import interface

- Type: change
- Phase: change
- What: Phase 04 adds the account kind "Beispielkonto" (KIND-01) and moves the line format to `fits(string $kind)`, after phase 50 of the application.
- Why: The user moves PayPal out of the application's core into a module; for that the application takes account kinds from modules, which this module has to show like every extension point (MOD-08), and its import format has to follow the changed interface.
- Cost of change: low


## 2026-12-25 Upgrade to wcc 0.47.1

- Type: approval
- Phase: upgrade
- What: project files brought from wcc 0.46.1 to 0.47.1: only the version line; the release hands out the source as it is, so there is no delivery build.
- Why: the skills of the installed version search for these keys and rules
- Cost of change: low

## 2026-12-24 Upgrade to wcc 0.46.1

- Type: approval
- Phase: upgrade
- What: project files brought from wcc 0.46.0 to 0.46.1: the project CLAUDE.md takes the rules that a line shown to the user stands on its own and that no more than about seven decisions are asked at once
- Why: the skills of the installed version search for these keys and rules
- Cost of change: low


## 2026-12-24 Every extension point means what the application collects from modules

- Type: change
- Phase: change
- What: The module shows every extension point the application really collects from modules (the tags by which it gathers their services and the delivering methods of the module manifest, taken from the running application by the test of MOD-11, which is built after phase B3 of vereinshafen removes `ExtensionPoints`), each with a test, and gains an example when the application collects more; phases 02 and 03 of milestone 1 add slots, settings cards, file storage, import formats and sources on other servers. The measure also counts what the application reads or records per module (public pages, sources on other servers, style sheets, script controllers, stored files by their owner); for the script controllers phase 03 adds a counter of the remaining characters to the form for a note (CTRL-01), which the tests can show only as far as the page names the controller and the application delivers its script, since the module has no browser tests. Account providers are not part of it: the application accepts them only from itself and its core modules from its phase 42 on, and the module gets no example that adds a login or takes over the mail of an installation that tries it. As before: working with the newest Vereinshafen is a goal, and a break is fixed promptly; the module never becomes a club feature or a library and stays German only; a generator or skeleton for new modules is a separate repository and is not created from this module.
- Why: The user removes the list the application kept by hand, which had missed points the core collects, and wants MOD-07 of the application measured by what the core really collects.
- Cost of change: low
- Replaces: 2026-12-24 Every extension point means the application's own list

## 2026-12-24 Upgrade to wcc 0.46.0

- Type: approval
- Phase: upgrade
- What: project files brought from wcc 0.43.0 to 0.46.0: the project CLAUDE.md takes the rules on product code without test-only parts, on pushing only the base branch, on what a green check covers and on long failed runs
- Why: the skills of the installed version search for these keys and rules
- Cost of change: low

## 2026-12-24 The new examples are built in milestone 1, before its release

- Type: change
- Phase: change
- What: Phases 02 and 03 belong to milestone 1, whose release waits for them.
- Why: The user chose one release instead of two; the application waits for the examples.
- Cost of change: low

## 2026-12-24 The source on another server is an image from the project homepage

- Type: change
- Phase: change
- What: The manifest allows images from `https://vereinshafen.github.io`, and the public page of the module shows the logo `https://vereinshafen.github.io/logo.svg` from there.
- Why: The user chose it over a source that is only declared: the example shows the effect, only that one page loads from the address, and it is the project's own homepage.
- Cost of change: low

## 2026-12-24 Names and formats of the new examples

- Type: decision
- Phase: change
- What: The right is `example.configure`, the setting `example.notice`, the column `example__note.file_id` (nullable, foreign key to `core__file`, `ON DELETE SET NULL`), the route `example_file` at `/example/file/{id}`, the import format `example_lines` with the head line `VEREINSHAFEN-EXAMPLE-LINES` and the fields `id;date;cents;counterparty;purpose` (ARCHITECTURE.md).
- Why: They follow the prefixes the application demands and the patterns its developer handbook gives; the user was shown them with the plan on 2026-12-24.
- Cost of change: high

## 2026-12-24 A right of its own for the notice

- Type: decision
- Phase: change
- What: Saving the notice needs the new right "Beispielmodul einstellen", not the right to use the notes.
- Why: The notice stands on every page and on the login page, so someone who may only write notes should not set it.
- Cost of change: medium

## 2026-12-24 Q1: refused-input messages become translation keys, in a later milestone

- Type: change
- Phase: change
- What: In a later milestone the module passes the messages of refused input to the forms as translation keys with its own translation domain instead of finished German texts (UI-03, under "Later"); until then the narrow exception in the UI-02 test stays.
- Why: The user answered Q1 with yes: it should become best practice, and the example module should show the pattern the application's check expects.
- Cost of change: low

## 2026-12-23 A German message looked up twice counts as German

- Type: decision
- Phase: phase 01
- What: The UI-02 page test accepts a refused-input message that the module translated from `example.de.yaml` and the form looks up a second time, and still requires it on the page; every other missing or fallback message fails.
- Why: The user sees the German text from the translation file, and this phase changes no code.
- Cost of change: low

## 2026-12-23 MOD-05 sub entry checked with the entry open

- Type: decision
- Phase: phase 01
- What: The test checks "Notizen per Mail" on `/example`, where the menu entry is open, because the application shows sub entries only then.
- Why: On the dashboard the application's layout hides the sub entry.
- Cost of change: low

## 2026-12-23 Phase 01 writes every test before the plans run

- Type: decision
- Phase: phase 01
- What: All tests are written first; each plan only runs its component's tests and repairs faults of the tests, and a test showing the code misses its requirement stays failing as an open decision.
- Why: The code exists and no file outside `tests/` may change.
- Cost of change: low

## 2026-12-23 One test file per plan, shared trait `ExampleFixture`

- Type: decision
- Phase: phase 01
- What: Each plan of phase 01 owns one test file; the shared trait `tests/ExampleFixture.php` is repaired only by the notes plan.
- Why: Plans of one wave must touch different files.
- Cost of change: low

## 2026-12-23 Phase 01 documentation is only checked

- Type: decision
- Phase: phase 01
- What: The documentation plan of phase 01 checks README.md against DOC-02, and a gap becomes an open decision instead of an edit.
- Why: No file outside `tests/` may change in this phase.
- Cost of change: low

## 2026-12-23 MOD-07 times fixed in UTC

- Type: decision
- Phase: phase 01
- What: The MOD-07 test stores notes at fixed UTC times and expects fixed German times (summer with a day change, winter).
- Why: The test then proves the conversion regardless of the container's time zone.
- Cost of change: low

## 2026-12-23 UI-02 tested in three places

- Type: decision
- Phase: phase 01
- What: UI-02 is tested on the member form, on the module's pages as a table of cases, and on the mail by its stored text.
- Why: Each needs a different test base.
- Cost of change: low

## 2026-12-23 Test users for the right

- Type: assumption
- Phase: phase 01
- What: A user without the right is a signed-in non-administrator with no role; a user with the right has a role with only "Beispielnotizen benutzen"; the administrator never shows refusal.
- Why: The administrator holds every right, so only a plain account shows refusal.
- Cost of change: low

## 2026-12-23 MOD-03 refusal covers opening and submitting

- Type: assumption
- Phase: phase 01
- What: Without the right, opening and submitting the notes page and the mail page are refused, and nothing is saved or sent.
- Why: Refusing only the page view would leave the form open.
- Cost of change: low

## 2026-12-23 MOD-04 public page reveals no data

- Type: assumption
- Phase: phase 01
- What: A visitor without login gets `/example/about`, which shows neither a note's text nor the administrator's address.
- Why: The page is public, so it must not leak stored data.
- Cost of change: low

## 2026-12-23 MOD-05 menu entries and their targets

- Type: assumption
- Phase: phase 01
- What: Users with the right see "Beispielnotizen" (`/example`) and "Notizen per Mail" (`/example/mail`) in the side menu; users without it see neither.
- Why: These are the entries the module registers.
- Cost of change: low

## 2026-12-23 MOD-06 dashboard card text

- Type: assumption
- Phase: phase 01
- What: With two notes the card reads "2 Notizen." and links to `/example` with "Zu den Notizen"; without the right there is no card.
- Why: That is the card the module renders today.
- Cost of change: low

## 2026-12-23 MOD-07 command lists in German time

- Type: assumption
- Phase: phase 01
- What: The command lists notes newest first in German time (UTC+1 in winter, UTC+2 in summer) as `dd.mm.yyyy hh:mm`.
- Why: Fixed winter and summer times show the time zone is applied.
- Cost of change: low

## 2026-12-23 NOTE-03 limits and messages

- Type: assumption
- Phase: phase 01
- What: An empty note is refused with "Bitte eine Notiz eingeben.", 256 characters with "Die Notiz darf höchstens 255 Zeichen lang sein.", and 255 characters are accepted.
- Why: The boundary shows where the limit lies.
- Cost of change: low

## 2026-12-23 NOTE-04 and NOTE-06 sorting checked both ways

- Type: assumption
- Phase: phase 01
- What: Sorting by text and by date is checked in both directions with fixed creation times.
- Why: Distinct times make the order unambiguous.
- Cost of change: low

## 2026-12-23 NOTE-05 search ignores case

- Type: assumption
- Phase: phase 01
- What: A search for part of a note's text in different case shows only the matching notes.
- Why: That is what a user typing a search expects.
- Cost of change: low

## 2026-12-23 MAIL-01 sent means queued in the outbox

- Type: assumption
- Phase: phase 01
- What: The mail counts as sent when it waits in the application's outbox for the entered address with subject "Notizen: <number>" and every note listed newest first, one per line.
- Why: Delivery is the application's job, not the module's.
- Cost of change: low

## 2026-12-23 MAIL-02 address messages

- Type: assumption
- Phase: phase 01
- What: A blank address is refused with "Bitte eine Adresse eingeben." and an invalid one with "Das ist keine gültige E-Mail-Adresse.", and nothing is queued.
- Why: These are the messages the form shows.
- Cost of change: low

## 2026-12-23 REM-06 remark limit on the member form

- Type: assumption
- Phase: phase 01
- What: A remark of 256 characters brings the member form back with an error at "Bemerkung" and keeps the stored remark; 255 characters are accepted.
- Why: The boundary shows where the limit lies.
- Cost of change: low

## 2026-12-23 UI-02 pages checked for German texts

- Type: assumption
- Phase: phase 01
- What: The application's translation check runs on the mail page, the public page, the dashboard with card and menu, the member form and the notes page with a refused input, and the mail by its subject and body.
- Why: These are the places the requirement names.
- Cost of change: low

## 2026-12-23 Existing test names stay

- Type: assumption
- Phase: phase 01
- What: Existing tests keep their names with the application's IDs and new tests use this project's IDs, so `MOD_06` appears in two tests.
- Why: Renaming tests is a change, not an addition.
- Cost of change: low

## 2026-12-23 Planning files stay out of the release archive; CI also runs on milestone branches

- Type: change
- Phase: change
- What: `.gitattributes` excludes `/.project`, `/CLAUDE.md` and `/.claude` from the release archive, the CI workflow also runs on pushes to `wcc/milestone-*`, and the planning documents are pushed to the public repository.
- Why: The user agreed to each: the archive keeps holding only the module, every phase is checked on both databases, and the documents may be public.
- Cost of change: low

## 2026-12-23 The module is built and tested in the checkout of the application next door

- Type: decision
- Phase: spec
- What: Work on this machine uses the checkout of Vereinshafen in the folder `vereinshafen` beside this project, in its current state, not a clone of its own.
- Why: The user chose it: both are developed together, so the module is tested against the application as it is now.
- Cost of change: low

## 2026-12-23 Tests for the untested promises are added first

- Type: change
- Phase: change
- What: The 14 requirements of the adopted module that have no automated test get one, as the first phase of milestone 1; a test that fails becomes an open decision and no code is changed to make it pass.
- Why: The user chose it: as an example module it then also shows how each kind of extension is tested.
- Cost of change: low

## 2026-12-23 Adopted at e635f73

- Type: approval
- Phase: spec
- What: The user approved the requirements read from the existing code as milestone 0; the table schema (`example__note`, `example__remark`), the URLs `/example`, `/example/mail` and `/example/about`, the right `example.use` and the release archive are adopted as built.
- Why: The module exists and is released; nothing is rebuilt, and the documents describe what is there.
- Cost of change: high
