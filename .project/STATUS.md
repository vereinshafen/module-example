STATUS: DONE

<!-- Allowed values: IDEA, IDEA_DONE, SPEC_REVIEW, READY, IN_PROGRESS, MANUAL_CHECK, BLOCKED, DONE -->

## Current state

<!-- Where the project stands: the fields below and at most a few lines
     more, one or two sentences each. What happened is in the git history,
     what waits for the user under "Open manual checks", what was agreed
     in DECISIONS.md. -->

- Milestone: 1
- Phase: -
- Base branch: wcc/milestone-1
- Last done: 01 Every requirement of milestone 1 now has an automated test named with its ID; all 36 module tests pass, and no module code changed.
- Next: release of milestone 1 (CI green on PostgreSQL and MariaDB at 59895b5)

## Open manual checks

<!-- Requirements verified as "manual" that the user still has to look at,
     one line each: "- UI-04 (03): <requirement>". The guide is in
     phases/<id>/CHECKS.md. /wcc:project walks through them at the end of the
     milestone. -->

- none

## Open decisions

<!-- Questions only the user can answer: findings that would change
     REQUIREMENTS.md, SPEC.md or ARCHITECTURE.md, and wishes not yet taken
     up. One question each, with context, options and a recommendation.
     /wcc:project asks them before it builds and takes answers any
     time. -->

- Q1 (phase 01, plan 01-06): Should the module hand its error messages to the forms as translation keys instead of finished German texts?
  - Context: The notes page and the mail page translate "Bitte eine Notiz eingeben.", the 255-character message and "Bitte eine Adresse eingeben." themselves and pass the German text on; the form then looks that text up again, and the application's German-text check reports it as missing. Users see German; the module's test accepts this one case.
  - Options: 1. Leave it; the test keeps its narrow exception. 2. In a later milestone pass the keys with the module's translation domain, so the application's own check passes unchanged.
  - Recommendation: 2, because an example module should show the pattern the application's check expects; it is a small code change this milestone does not allow.
  - Affects: UI-02, NOTE-03, MAIL-02

## If BLOCKED

- Reason: -
- Decision needed: -
