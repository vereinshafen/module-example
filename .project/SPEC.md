# SPEC: Example module of Vereinshafen

Goals and non-goals are in IDEA.md, the requirements in REQUIREMENTS.md.

## Stack

The module brings no dependencies and no lock file. Everything below is
provided by the application it is installed into, in the application's
versions; the versions named are those the CI workflow of this repository
sets.

- PHP 8.5
- Symfony (framework bundle, forms, validator, security, messenger,
  console, translation), Twig with Twig components, Doctrine ORM and DBAL:
  versions of the application
- Databases: PostgreSQL 19 and MariaDB 12.3
- Tests: PHPUnit with the test support classes of the application
  (`Vereinshafen\Core\Tests\Support`); the application's test setup rolls
  the database back after each test (DAMA DoctrineTestBundle)
- Linter: PHP-CS-Fixer and PHPStan with the configuration of the
  application
- Module or package name: Composer package `vereinshafen/module-example`,
  type `vereinshafen-module`; module id `example`; PHP namespace
  `Vereinshafen\Example`; table prefix `example__`; translation domain
  `example`; Twig namespace `@Example`; route names `example_*`

## References

- Vereinshafen (the application): https://github.com/vereinshafen/vereinshafen.
  While both are developed on one machine, the checkout of the application
  lies beside this one (`../vereinshafen`) and is used in its current
  state: its `compose.module.yaml` mounts this folder, or a worktree of it,
  as `modules/example` into its tools container, where tests, linter and
  static analysis run (commands in the project CLAUDE.md). The CI instead
  checks this repository out into `modules/example` of a checkout of the
  application. Until the first release of the application it
  is in its branch `wcc/milestone-1`. Which versions of it fit is in the
  manifest (`extra.vereinshafen.requires-core` in composer.json) and not
  repeated here
- Homepage of the project, https://vereinshafen.github.io (repository
  `vereinshafen/vereinshafen.github.io`): from phase 03 the public page of
  the module loads the image `https://vereinshafen.github.io/logo.svg`
  from it, which is published there; no account, no credential
- Developer handbook of Vereinshafen: `docs/dev/index.md` in the repository
  of the application; settles how a module is written, which interfaces the
  application offers to modules and what they mean

## Accounts and secrets

- GitHub: login of `gh`, for pushing and for releases
- The tests need `APP_SECRET` and `DATABASE_URL` in the `.env` of the
  checkout of the application; README.md names values that are enough for
  tests and are no secrets

## Machine prerequisites

- Elevated rights (administrator, root): none
- Docker with Compose: the tests run in the tools container of the
  application (`compose.tools.yaml`)
- A checkout of the application beside this repository, with its
  dependencies installed (`composer install` in its tools container) and
  the folder `modules/example` created in it

## Repository

- Host: https://github.com/vereinshafen/module-example, public
- Tool: `gh` logged in with the scopes repo and workflow
- Licence: AGPL-3.0-or-later
- CI: `.github/workflows/ci.yml`, on pushes to `main` and
  `wcc/milestone-*`, on pull requests,
  every Monday, on request with a branch or tag of the application, and
  called by the release workflow. It checks out the application (the given
  ref, else its newest version tag, else `wcc/milestone-1`) with the module
  at `modules/example` and runs `bin/phpunit modules/example/tests` on
  PostgreSQL and on MariaDB, `vendor/bin/php-cs-fixer check --diff
  modules/example` and `vendor/bin/phpstan analyse --no-progress
  --memory-limit=1G modules/example`. There are no end-to-end tests.

## Release

- Version tag: `vX.Y.Z`, annotated; the last one is `v1.0.0`. Next version:
  the user confirms
- Remote: `origin`, git@github.com:vereinshafen/module-example.git
- Tools: `gh` logged in with the scopes repo and workflow
- Before the tag: CI green on the pushed commit of `main` (`gh run list
  --branch main --workflow ci.yml --limit 1`)
- The tag starts: the workflow `release.yml`. It runs the CI workflow, then
  builds `vereinshafen-example-X.Y.Z.zip` from `git archive` of the tag
  (without what `.gitattributes` marks `export-ignore`: `.github`, `tests`,
  the git files, the planning documents in `.project`, `CLAUDE.md` and
  `.claude`), inside a folder `example`, writes the version of the tag
  into `composer.json` and `src/ExampleModule.php` of the archive, and
  creates the release with the archive, or uploads the archive to a release
  that exists
- Notes: the message of the annotated tag (`gh release create
  --notes-from-tag`)
- Done when: `gh release view vX.Y.Z` lists `vereinshafen-example-X.Y.Z.zip`

## Documentation

- D1 User documentation: none; the module has no users of its own
  (IDEA.md)
- D2 Developer documentation: README.md, in German, for module authors,
  covers what the module shows, installing a release and running the tests.
  How to write a module is in the developer handbook of the application
