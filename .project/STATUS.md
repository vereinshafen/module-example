STATUS: IN_PROGRESS

<!-- Allowed values: IDEA, IDEA_DONE, SPEC_REVIEW, READY, IN_PROGRESS, MANUAL_CHECK, BLOCKED, DONE -->

## Current state

<!-- Where the project stands: the fields below and at most a few lines
     more, one or two sentences each. What happened is in the git history,
     what waits for the user under "Open manual checks", what was agreed
     in DECISIONS.md. -->

- Milestone: 2
- Phase: -
- Base branch: wcc/milestone-2
- Last done: 02 The module brings the right "Notizen verwalten" (example.notes): the administrator sees page, menu entry and dashboard block as before, every other user sees none of them and is refused the page.
- Next: F1, the user's changes, then the work stops; 03 Notes in areas after phase 08
  of vereinshafen. `core_version` in
  `scripts/ci` names the core's branch `wcc/milestone-2` until that milestone is
  merged, then `main`, and after the core's first release its tag, with the
  handbook link in `README.md`. No release and no version tag before the user asks.

## Open manual checks

<!-- Requirements verified as "manual" that the user still has to look at,
     one line each: "- UI-04 (03): <requirement>". The guide is in
     phases/<id>/CHECKS.md. /wcc:project walks through them at the end of the
     milestone. -->

- NOTE-03 (F1): The dashboard block cuts each of the three newest notes to one line and does not widen the page on a phone.

## Open decisions

<!-- Questions only the user can answer: findings that would change
     REQUIREMENTS.md, SPEC.md or ARCHITECTURE.md, and wishes not yet taken
     up. One question each, with context, options and a recommendation.
     /wcc:project asks them before it builds and takes answers any
     time. -->

- Q1 (phase F1): Should a migration of a module change a column with plain SQL instead of Doctrine's schema API, now that this API is deprecated?
  - Context: Doctrine DBAL 4.6 marks the schema API's change methods as deprecated and offers no replacement that works inside a migration (E2); both forms were tried and both keep the notes. The core's rule says migrations use the schema API, so the module follows it and uses the deprecated call, as the first migration already does.
  - Options: 1. Keep the schema API as the core's rule says and accept the deprecation. 2. Use plain SQL (`ALTER TABLE ... ALTER COLUMN text TYPE TEXT`) in the module and change the core's rule. 3. Ask the core to offer a way of its own.
  - Recommendation: 1 for now, because it follows the rule of the core; the rule belongs to the core and is decided there, where all modules follow it.
  - Affects: NOTE-11, the core's "Rules for the code", the README example of a second migration

## If BLOCKED

- Reason: -
- Decision needed: -
