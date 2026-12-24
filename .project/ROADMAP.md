# ROADMAP: Example module of Vereinshafen

<!-- A milestone is a version: it ends with all end-to-end tests and a tag.
     A phase is a slice of it that runs and can be checked.
     /wcc:project inserts feedback phases (F1, ...) for reported bugs,
     backlog phases (B1, ...) for backlog items the user takes in, tooling phases (T1, ...) for work on the development environment, need phases (N1, ...) for what another project needs from this one, and further milestones before "Later".
     A finished phase shrinks to one line. -->

## Milestone 0: the example module as released and changed since

Done: adopted from the existing code

## Milestone 1: tests for the existing behaviour, an example for every extension point

- [x] 01 Tests for the existing behaviour (MOD-03, MOD-04, MOD-05, MOD-06, MOD-07, NOTE-02, NOTE-03, NOTE-04, NOTE-05, NOTE-06, MAIL-01, MAIL-02, REM-06, UI-02)
- [ ] 02 Settings card and slots.
      Requirements: SET-01, SET-02, SET-03, SLOT-01, SLOT-02, SLOT-03.
      Depends on: 01.
      Affects: README.md (names the settings card, the notice, the link on
      the login page and the section on the page of a member).
      Success criteria:
      1. A user with the right "Beispielmodul einstellen" finds the card
         "Beispielmodul" on the settings page of the system and saves a
         notice there; a user without the right does not see the card.
      2. The saved notice stands above the content of the pages of the
         application and on the login page; after clearing it, nothing is left.
      3. The login page shows a link to the public page of the module.
      4. The page of a member shows the remark of that member in a section
         of its own.
- [ ] 03 Files, import format, a source on another server and a script controller.
      Requirements: FILE-01, FILE-02, FILE-03, IMP-01, IMP-02, IMP-03,
      IMP-04, SRC-01, CTRL-01, MOD-11, UI-04.
      Depends on: 02; MOD-11 after phase B3 of vereinshafen, which
      removes `ExtensionPoints` and offers what the core collects to tests;
      FILE-01 and FILE-02 after phase 42 of vereinshafen, whose download
      takes the owner of the file.
      Affects: DATA-01 (the table of the notes gains a column; its test
      stays as it is), README.md (names the file of a note, the import
      format and the image from the homepage).
      Success criteria:
      1. A note saved with a file shows the name of the file in the list,
         and the link downloads the file unchanged.
      2. The import of the finance module shows the bookings of a file in
         the line format of the module in its preview, and reports a
         broken line with its number.
      3. The public page of the module shows the logo from
         `https://vereinshafen.github.io/logo.svg`, and the application
         allows images from that address while the module is on.
      4. Everything the application collects from modules has an example
         in the module, and a test fails when it collects more.
      5. The form for a new note names the module's script controller
         for the remaining characters, and the application delivers it.

## Later

- An example for each extension point the application gains after
  milestone 1 (MOD-08)
- A test for every example added later
- Messages of refused input are handed to the forms as translation keys
  with the module's translation domain, the pattern the application
  expects from modules (UI-03)
