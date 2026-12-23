# ROADMAP: Example module of Vereinshafen

<!-- A milestone is a version: it ends with all end-to-end tests and a tag.
     A phase is a slice of it that runs and can be checked.
     /wcc:project inserts feedback phases (F1, ...) for reported bugs,
     backlog phases (B1, ...) for backlog items the user takes in, tooling phases (T1, ...) for work on the development environment, need phases (N1, ...) for what another project needs from this one, and further milestones before "Later".
     A finished phase shrinks to one line. -->

## Milestone 0: the example module as released and changed since

Done: adopted from the existing code

## Milestone 1: tests for the existing behaviour

- [ ] 01 Tests for the existing behaviour.
      Requirements: MOD-03, MOD-04, MOD-05, MOD-06, MOD-07, NOTE-02, NOTE-03, NOTE-04, NOTE-05, NOTE-06, MAIL-01, MAIL-02, REM-06, UI-02.
      Success criteria:
      1. Each of these requirements has a test in `tests/` that carries its ID in its name.
      2. All tests of the module pass on PostgreSQL and on MariaDB in the CI.
      3. No file outside `tests/` changed: a test that fails shows that the code does not do what its requirement says, and becomes an open decision for the user instead of a change to the code or a weaker test.

## Later

- An example for each further extension point the application offers to
  modules
- A test for every example added later
