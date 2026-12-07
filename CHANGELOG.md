# Changelog

All notable changes to this project will be documented in this file.

## [Unreleased]

## [0.1.0] - 2026-12-07

### Added

- Initial release, extracted from `fga-php/melange-laravel` `0.2.0`.
- `FgaManager` with named drivers, `Fga::driver()`, `Fga::extend()`, and
  `Fga::fake()`.
- `Fga\Laravel\Facades\Fga`.
- `HasFgaIdentity` model trait and `accessibleBy` query scope.
- `FgaPolicy` base class and config-driven gate registration.
- Generic commands: `fga:check`, `fga:explain`, `fga:list-objects`, and
  `fga:list-subjects`.
- Publishable `config/fga.php`.
- Testbench suite with the in-memory fake checker.
