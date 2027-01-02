# ARCHITECTURE: module-example

The module is a Symfony bundle in the form the core asks for. The README lists
which file shows which extension point.

- The core loads the classes in `src/`, the migrations and the translations; the
  bundle class is empty.
- `NoteController` saves a note and mails it to the address the settings card
  stored under `example.recipient`. Nothing is sent without an address.
- Milestone 2: `ExampleRights` brings `example.notes` under the heading "Notizen"; page, menu entry and
  dashboard block name the right; from phase 03 on the right knows areas, `Note` implements
  `BelongsToAreaInterface`, and the delete action checks the note with
  `#[IsGranted('example.notes', subject: 'note')]`.
- The column `text` became `TEXT` with a second migration, the first one stays as it is: the
  example of how a module changes its table and keeps its entries.
- `scripts/ci` fetches an unchanged copy of the core and calls its
  `scripts/check-module` with this folder. Linter and tests run there with the
  configuration of the core; the module has none of its own.
