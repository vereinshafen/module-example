# IDEA: module-example

## Idea

An example module for Vereinshafen that keeps a list of notes. It shows every
extension point of the core once and is the template for all later modules.

## Problem

Whoever writes a module needs a small one that works, to read and to copy.

## Goals

1. Every extension point of the core is shown once, as simply as possible.
2. A developer can copy the module and turn it into one of their own.
3. What is awkward in the module shows where the core should become simpler.

## Scope of the first version

- The extension points of layer 1 of the core: a page with a table of its own,
  a menu entry, a block on the dashboard, a settings card, a scheduled task, an
  event, a command, a form with a message of its own, and a mail.

## Target vision (final scope)

- The module grows with every layer of the core.

## Non-goals

- A notes program anyone would install for its own sake.

## Possible later (neither goal nor ruled out)

- A Stimulus controller and other files in `assets/`.

## Constraints

- PHP and Symfony as the core brings them; the code style of the core.

## Repository and publication

- Repository: public on GitHub under AGPL-3.0, `vereinshafen/module-example`
- Publication: the ZIP of a version as a release artifact; none before the user
  asks for it

## Documentation

- End users: none; the texts on the page say all there is
- Developers: authors of modules, `README.md` in German; the interfaces are
  described in the developer handbook of the core

## Success criterion

The module is uploaded as a ZIP to an unchanged application, is switched on and
works, and its own tests prove every extension point.

## In clarification

- none

## Open for the SPEC

- none
