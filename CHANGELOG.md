# Changelog

All notable changes to this project will be documented in this file.

## [Unreleased]

## [0.4.0] - 2026-12-14

### Added

- Intercept Laravel gate checks and delegate them to the configured driver,
  using the ability name as the FGA action. No policy classes or gate mappings
  are required. Guests are evaluated as the wildcard subject for
  `fga.subject_type` (`user:*`), so wildcard grants apply to public access.
- Add the `gate_interception` configuration option, enabled by default, to
  disable gate interception.

### Removed

- **Breaking:** remove `Fga\Laravel\Policies\FgaPolicy`; write a plain Laravel
  policy calling `Fga::allows()` when you need custom logic.
- **Breaking:** remove the `fga.gates` configuration option and config-driven
  gate registration.

## [0.3.0] - 2026-12-14

### Changed

- Require `fga-php/fga` `^0.4.0`.
- Use `Fga\Evaluation\Batch\BatchSemantic` and `BatchResult` for `Fga::evaluateAll()`,
  and `Decision::$allowed` for boolean results from `fga-php/fga`.

## [0.2.1] - 2026-12-08

### Changed

- Refined PHPDoc return types for entity type resolution and presentation output.
- Preserved the concrete model type through `HasFgaIdentity::accessibleBy()` with a generic
  query builder type.

## [0.2.0] - 2026-12-07

### Changed

- Consume `fga-php/fga` `0.3.0` and its `Fga\Evaluator` contract.
- Replace `Fga::check()`/`Fga::checkBulk()` with `Fga::evaluate()`/
  `Fga::evaluateAll()` and add `Fga::allows()` for boolean gate and policy use.
- Replace `Fga::listObjects()`/`Fga::listSubjects()` with
  `Fga::searchResources()`/`Fga::searchSubjects()`.
- Add `Fga::evaluation()` for batch construction and `Fga::searchActions()`.
- Bind the optional capability contracts (`SubjectSearcher`, `ResourceSearcher`,
  `ActionSearcher`, `Explainer`, `Expander`, `AccessFilter`) in the container.
- Replace `HasFgaIdentity::fgaObject()` with `fgaSubject()` and `fgaResource()`.
- Make `accessibleBy()` fall back to `Fga\ResourceSearcher` when the driver does
  not implement `Fga\AccessFilter`.
- Rename the list commands to `fga:search-resources` and
  `fga:search-subjects`; replace `--after` with `--cursor`.
- Rename the fake from `FakeChecker` to `FakeEvaluator`.
- Add `EntityResolver` for model and string entity conversion.

### Breaking

The public API is a clean break. There are no aliases or method shims.

| Before | After |
|---|---|
| `Fga::checker()` | `Fga::driver()` |
| `Fga::check(...)` | `Fga::allows(...)` or `Fga::evaluate(...)` |
| `Fga::checkBulk(...)` | `Fga::evaluateAll(...)` |
| `Fga::listObjects(...)` | `Fga::searchResources(...)` |
| `Fga::listSubjects(...)` | `Fga::searchSubjects(...)` |
| `fga:list-objects` | `fga:search-resources` |
| `fga:list-subjects` | `fga:search-subjects` |
| `--after` | `--cursor` |
| `HasFgaIdentity::fgaObject()` | `fgaSubject()` / `fgaResource()` |
| `Fga\Testing\FakeChecker` | `Fga\Testing\FakeEvaluator` |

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
