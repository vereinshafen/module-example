# SPEC: module-example

Goals and non-goals are in IDEA.md, the requirements in REQUIREMENTS.md.

## Stack

- What the core brings: PHP 8.5, Symfony 7.4, Doctrine ORM, Twig, PHPUnit,
  PHPStan, PHP-CS-Fixer. The module has no dependency of its own.
- Package name: `vereinshafen/module-example`, id `example`

## References

- The core: https://github.com/vereinshafen/vereinshafen, branch
  `main`. `scripts/ci` fetches it; its variable `core_version` is the
  one place that names the branch for the checks.
- The interfaces for modules: `docs/entwickler/module.md` of the core

## Accounts and secrets

- none

## Machine prerequisites

- Elevated rights: none
- Git, and Docker with Compose

## Repository

- Host: https://github.com/vereinshafen/module-example, public
- Tool: `gh`
- CI: `.github/workflows/ci.yml` runs `scripts/ci` on pushes to `main` and
  `wcc/milestone-*` and on pull requests

## Publication

- `.github/workflows/release.yml`: a version tag publishes the ZIP as a release;
  started by hand it only packs. No tag before the user asks for one.

## Documentation

- Developers: `README.md`, German

## Testing

- One test class, `tests/ExampleModuleTest.php`, that runs inside the core with the
  module enabled. Code style: the rules in CLAUDE.md of the core.
