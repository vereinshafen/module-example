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
- [x] 02 Settings card and slots (SET-01, SET-02, SET-03, SLOT-01, SLOT-02, SLOT-03)
- [x] 03 Files, import format, a source on another server and a script controller (FILE-01, FILE-02, FILE-03, IMP-01, IMP-02, IMP-03, IMP-04, SRC-01, CTRL-01, MOD-11, UI-04)
- [ ] 04 Account kind of the module, and the line format on the changed
      interface. Requirements: KIND-01.
      Depends on: phase 50 of vereinshafen (account kinds from modules;
      `FileFormatInterface::fits` takes the key of a kind).
      Affects: README.md (the list of examples), the application's
      `docs/dev/modules.md` names the place in the example module in its
      own phase 50.
      Success criteria:
      1. With the module and the finance module switched on, an account of
         the kind "Beispielkonto" can be created and is listed with that
         kind.
      2. A file in the line format is imported into such an account and
         into a bank account, and refused for a cash box.
      3. The test that compares the examples with what the application
         collects from modules passes with account kinds among them.
      4. The existing tests of the import format pass on the changed
         interface.

## Later

- An example for each extension point the application gains after
  milestone 1 (MOD-08)
- A test for every example added later
- Messages of refused input are handed to the forms as translation keys
  with the module's translation domain, the pattern the application
  expects from modules (UI-03)
