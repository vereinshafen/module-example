# ROADMAP: Example module of Vereinshafen

<!-- A milestone is a version: it ends with all end-to-end tests and a tag.
     A phase is a slice of it that runs and can be checked.
     /wcc:project inserts feedback phases (F1, ...) for reported bugs,
     backlog phases (B1, ...) for backlog items the user takes in, tooling phases (T1, ...) for work on the development environment, need phases (N1, ...) for what another project needs from this one, and further milestones before "Later".
     A finished phase shrinks to one line. -->

## Milestone 0: the example module as released and changed since

Done: adopted from the existing code

## Milestone 1: tests for the existing behaviour

- [x] 01 Tests for the existing behaviour (MOD-03, MOD-04, MOD-05, MOD-06, MOD-07, NOTE-02, NOTE-03, NOTE-04, NOTE-05, NOTE-06, MAIL-01, MAIL-02, REM-06, UI-02)

## Later

- An example for each further extension point the application offers to
  modules
- A test for every example added later
- Messages of refused input are handed to the forms as translation keys
  with the module's translation domain, the pattern the application
  expects from modules (UI-03)
