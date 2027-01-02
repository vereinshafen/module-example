# DECISIONS

Every decision Claude takes without asking, and every assumption, is recorded
here, as long as it holds. What a phase chose at a
low cost of change stays in its phase folder (`CONTEXT.md`) and goes
with it; `wcc tidy` removes such entries of built phases from here.

An entry is a heading of the second level with the date and a short title,
followed by these lines:

```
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

<!-- Entries follow below this line, newest first: a new entry goes
     directly under this comment. -->

## 2027-01-02 Notes lie in areas, with one right for all

- Type: approval
- Phase: change
- What: `example.notes` becomes a right per area for seeing, adding and deleting; the migration that creates the table gets the area and a later timestamp instead of a third migration, which could not fill a required column for stored notes.
- Why: The user's decision; old notes need not be kept, and a template must not show a migration that fails with data.
- Cost of change: medium

## 2027-01-01 The second migration uses the schema API although it is deprecated

- Type: approval
- Phase: phase F1
- What: The migration that makes `example_note.text` a TEXT column calls `Table::modifyColumn` of the schema API, deprecated since dbal 4.5, like the first migration does (E2).
- Why: The core's rule says migrations use Doctrine's schema API, and dbal 4.6 has no form of it without deprecation inside a migration. The user keeps it (Q1); the core's DECISIONS.md says when that changes. The migration stays as the example although no installation needs it.
- Cost of change: low

## 2027-01-01 A note has several lines, and the dashboard shows the newest three

- Type: change
- Phase: feedback on phase 02
- What: The dashboard block shows three notes and a link instead of a number; `text` becomes `TEXT` with a second migration, although no released installation exists.
- Why: The user keeps notes in an installation already, and the README shows with it how a module changes its table.
- Cost of change: medium

## 2027-01-01 The module follows layer 2 of the core in two phases

- Type: approval
- Phase: change
- What: A right of its own after phase 05 of the core, areas and deleting a note after phase 08; the work stops after each. While milestone 2 is built `core_version` in `scripts/ci` names the branch `wcc/milestone-2` of the core, afterwards `main` again.
- Why: The user approved it with the draft of milestone 2 of the core; from phase 05 on a page without a right is closed.
- Cost of change: low

## 2027-01-01 The draft of the module is approved

- Type: decision
- Phase: 01
- What: The module keeps notes and shows every extension point once. The controller reads the address and calls `Mailer::send()` itself. Checks run against the branch `main` of the core, named in `scripts/ci` only, and against the tag of the core's first release once there is one.
- Why: The user approved the draft with these changes; the core has no release yet.
- Cost of change: low

## 2027-01-01 Every text names the translation file of the module

- Type: decision
- Phase: 01
- What: Templates write `|trans(domain: 'example')`, not `trans_default_domain`.
- Why: `trans_default_domain` does not reach the content of `Core:Card`, which is a template of its own; the key would show instead of the text.
- Cost of change: low

## 2027-01-02 A note is deleted by a POST to its own address

- Type: assumption
- Phase: phase 03
- What: "Löschen" opens a Tabler dialog and posts to `/example/notes/{id}/delete` (route `example_notes_delete`); an unknown note gives 404, one of an area without the right 403.
- Why: It follows the handbook of the core and keeps the menu entry marked.
- Cost of change: medium

## 2027-01-02 The create migration of notes moves after the one of areas

- Type: assumption
- Phase: phase 03
- What: `Version20270101120000_CreateNote` becomes `Version20270102110000_CreateNote`, with `area_id` not null and a foreign key to `area` without `onDelete`.
- Why: Migrations run by timestamp and the table refers to `area`; no installation holds an earlier state.
- Cost of change: medium
