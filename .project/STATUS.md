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
- Last done: 03 Every note lies in one area: a user adds and sees notes only of the areas where they hold the right "Notizen verwalten", the list names the area and deletes a note after a dialog, and the demo of the core brings invented notes in "Jugend", "Sommerfest" and the archived area.
- After phase F4 of vereinshafen the module follows its new interfaces: the subject `Access`, the
  heading of its group of rights, the mail server from the environment.
- After F5 of the core and phase 03 the session that talks to the user starts the demo with this module and
  looks at every new or changed page itself, light and dark, wide and at phone width, for what tests do not
  notice: missing headings and icons, line breaks, unequal words, hints nobody understands. It fixes small
  faults at once and names the rest to the user.
- Next: all phases of milestone 2 are built; milestone 2 is closed, tagged and set DONE only when the user says so. `core_version` in
  `scripts/ci` names the core's branch `wcc/milestone-2` until that milestone is
  merged, then `main`, and after the core's first release its tag, with the
  handbook link in `README.md`. No release and no version tag before the user asks.
- The core's `scripts/check-module` refuses a module folder with capitals in its name and hashes every file of the module folder, `.project/` included, so a log written there during a check breaks PHPStan; checks of this module run in a fresh, lowercase worktree.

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

- none

## If BLOCKED

- Reason: -
- Decision needed: -
