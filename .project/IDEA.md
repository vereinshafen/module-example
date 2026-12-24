# IDEA: Example module of Vereinshafen

Adopted from the existing repository. What the repository did not say, the
user answered at the adoption (DECISIONS.md).

## Idea

A small module for Vereinshafen that shows how a module is built: a page
with notes, a card on the dashboard, a menu entry, a command, a mail
template, an extension of the member form, and tables of its own with
migrations. Whoever writes a module copies it as the starting point.

## Problem

Someone who wants to write a module for Vereinshafen has the developer
handbook, but no complete, running module to look at and copy. Without one,
every author has to find out alone how the extension points fit together,
how a module is tested inside the application, and how it is released.

## Goals

1. A module author finds each extension point the application collects
   from modules from outside shown once, in working code that is small
   enough to read and to copy.
2. The module keeps working with the current Vereinshafen: its tests run
   against the newest version of the application every week, on both
   databases the application supports. A break after a change of the
   application is a defect of the module and is fixed promptly.
3. The module is installed and released like any other module, so it also
   shows how a module lives in a repository of its own: tests, CI, a
   release archive.

## Scope of the first version

What exists at the adoption: version 1.0.0 and three later changes on
`main` that are not released yet (the mail page as a sub entry of the menu,
the card as a dashboard widget):

- a page with a form for a new note and the list of all notes
- a page that sends the notes by mail to an address the user enters
- a page that is open without login
- a card on the dashboard, a menu entry with a sub entry, a right, a
  stylesheet
- a console command that lists the notes
- a field "Bemerkung" in the member form, stored in a table of the module,
  kept in step with the members, also by a daily background task
- migrations for both tables
- tests, CI and a release workflow that publishes a zip archive

## Target vision (final scope)

The architecture is designed for this target vision; only the first version
is built for now.

- The module shows every extension point the application collects from
  modules from outside; when it collects a new one, the module gains its
  example.
- Every example has a test, so the module also shows how each kind of
  extension is tested.
- The module shows the practice the application expects from modules,
  not only what works: messages of refused input reach the forms as
  translation keys with the module's own translation domain.

## Non-goals

- A feature a club would use: the notes and remarks exist only to carry the
  examples.
- A library or base classes other modules depend on: the module is copied,
  not required.
- A user interface in languages other than German.
- A generator or skeleton for new modules: that becomes a repository of its
  own and is not created from this module.

## Possible later (neither goal nor ruled out)

- An example for what the application documents for modules without
  collecting it: a replaced mail delivery. Left out for now, because a
  module people switch on to try it should not take over the mail of the
  installation. (Login accounts of a module are not possible: the
  application accepts them only from itself and its core modules.)

## Constraints

- The module runs only inside Vereinshafen and has no dependencies of its
  own: language, framework, database layer and test tools are those of the
  application, in its versions.
- It builds only on what the application offers to modules, and on the
  members module and the finance module only while each is switched on.
- It works on PostgreSQL and MariaDB.
- The code is English, and so is the output of the console command. The
  texts users see in the browser and in mails are German, and so is
  README.md.

## Repository and publication

- Repository: public on GitHub, `vereinshafen/module-example`, under
  AGPL-3.0-or-later
- Publication: release artifacts: a zip archive per version tag on the
  releases page of the repository

## Documentation

- End users: none; the module has no users of its own beyond the people who
  try it. Installing a release is described in README.md.
- Developers: module authors, also outside contributors. README.md says how
  to install a release and how to run the tests; how to write a module is in
  the developer handbook of Vereinshafen, not here.

## Success criterion

A module author can install the released archive into Vereinshafen, switch
the module on, see each of its examples work, and run its tests against a
checkout of the application.

## In clarification

## Open for the SPEC

- none
