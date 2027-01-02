# REQUIREMENTS: module-example

One line per requirement: one checkable capability, its goal in IDEA.md, its
test level. IDs never change and are not reused.

Test levels: `unit` (checked in code), `e2e` (in a browser), `none` (wiring the
tests around it cover), `manual` (only what no test can judge).

## Milestone 1

### Notes (`NOTE`)

- NOTE-01 The entry "Notizen" in the menu leads to a page that lists the notes, newest first, and adds one (goal 1) [unit]
- NOTE-02 An empty note is refused with a message of the module at the field (goal 1) [unit]
- NOTE-03 The dashboard shows the three newest notes with their date, each cut to one line, and below them the link "Alle Notizen ansehen"; without notes it says "Es gibt noch keine Notizen." (goal 1) [unit]
- NOTE-04 The card "Notizen" in the settings takes an address; each new note is mailed to it, without an address nothing is sent; when the mail fails the note stays saved and the page says so (goal 1) [unit]
- NOTE-05 Notes older than a year are deleted every night (goal 1) [unit]
- NOTE-06 The command `example:notes` lists the notes (goal 1) [unit]
- NOTE-07 A listener adds the header `X-Example` to every answer (goal 1) [unit]

### Development (`DEV`)

- DEV-01 Linter and tests run in the repository of the module against the unchanged application, with the style rules of the core; the CI runs them on every push to `main` and `wcc/milestone-*` (goal 2) [none]
- DEV-02 A version tag packs the ZIP that the module page takes and publishes it; started by hand it only packs (goal 2) [none]

## Milestone 2

- NOTE-08 The module brings the right "Notizen verwalten" (`example.notes`); without it the page, its menu entry and the block on the dashboard do not appear (goal 1) [unit]
- NOTE-11 The text of a note has several lines and any length; the list shows its line breaks (goal 1) [unit]
- NOTE-09 Every note belongs to exactly one area, and the right `example.notes` holds per area, one right for seeing, adding and deleting. A new note is given one of the areas that are not archived and in which the user holds the right; where there is none, a hint stands in place of the form. The list, which names the area of each note, and the block on the dashboard show only notes of areas in which the user holds the right, archived ones included. The command, the nightly task and the mail on a new note cover all areas (goal 1) [unit]
- NOTE-10 Every note in the list has "Löschen", which asks first as UI-SPEC.md of the core says; a note of an area in which the user does not hold the right is refused with 403 by its address (goal 1) [unit]
- DEV-03 `scripts/demo-data.php` stores invented notes in "Jugend", in "Sommerfest" and in the archived area of the demo of the core and gives the role "Jugendleitung" the right for notes; it is not in the ZIP one uploads (goal 1) [none]

## Later

- What the later layers of the core add

## Out of scope

| What | Why |
|------|-----|
| A page under the settings | it is an ordinary page with `parent` in its menu entry (user, 2027-01-01) |
| A Stimulus controller | not in the user's list of 2027-01-01 |

## Coverage

| Requirement | Phase | Done |
|-------------|-------|------|
| NOTE-01 | 01 | x |
| NOTE-02 | 01 | x |
| NOTE-03 | 01 | x |
| NOTE-04 | 01 | x |
| NOTE-05 | 01 | x |
| NOTE-06 | 01 | x |
| NOTE-07 | 01 | x |
| DEV-01 | 01 | x |
| DEV-02 | 01 | x |
| NOTE-08 | 02 | x |
| NOTE-11 | F1 | x |
| NOTE-09 | 03 | x |
| NOTE-10 | 03 | x |
| DEV-03 | 03 | x |
