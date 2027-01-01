# ARCHITECTURE: module-example

The module is a Symfony bundle in the form the core asks for. The README lists
which file shows which extension point.

- The core loads the classes in `src/`, the migrations and the translations; the
  bundle class is empty.
- `NoteController` saves a note and mails it to the address the settings card
  stored under `example.recipient`. Nothing is sent without an address.
- The tests run in an unchanged copy of the core, in which `scripts/ci` mounts
  this folder as `modules/example`. PHP-CS-Fixer and PHPStan take the
  configuration of the core by reference.
