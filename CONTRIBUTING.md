# Contributing

## Requirements

- PHP 8.5 or 8.6 with Composer 2
- [just](https://github.com/casey/just) 1.59 or newer
- Docker and Docker Compose (optional; no local PHP is required)

Both PHP versions are supported. Quality checks run on PHP 8.5.

The package depends on `fga-php/fga` from Packagist. Clone and install this
repository:

```bash
git clone https://github.com/fga-php/laravel.git
cd laravel
just install
```

With Docker:

```bash
just docker run install
just docker test-all
```

## Commands

| Command | Description |
| --- | --- |
| `just test [mode]` | Run PHPUnit (`prefer-stable` or `prefer-lowest`). |
| `just quality` | Format, lint, analyze, guard, Rector, and validate. |
| `just qa` | Quality checks and both dependency modes. |
| `just docker test-all` | PHPUnit on PHP 8.5 and 8.6, both dependency modes. |
| `just docker qa` | Full Docker QA matrix. |
| `just coverage` | Run coverage with PCOV. |
| `just fix` | Apply Mago fixes and formatting. |

## Guidelines

- Every PHP file starts with `declare(strict_types=1);`.
- Follow the Mago PER-CS formatter; run `just fmt`.
- Keep application-facing behavior typed and covered by Testbench tests.
- Keep Laravel's conventional folders (`Commands`, `Concerns`, `Exceptions`,
  `Facades`, `Policies`). Put free functions in feature modules under
  `Presentation`.
- Load module functions through `src/bootstrap.php`.
- Use functions for stateless constructors, parsers, and transformers. Keep
  methods for stateful services and interface contracts.
- Public module functions use `snake_case`; classes use `PascalCase`; methods
  use `camelCase`.
- Omit the module name from function names when the namespace already provides
  it. Keep type qualifiers when several types share a module.
- Annotate public API with `@api` and implementation details with `@internal`.
- Use `namespace\func()` for same-module calls and namespace imports such as
  `Presentation\render()` for sibling modules.
- Tests mirror the module layout under `tests/Unit`.
- Prefer PHP 8.4/8.5 idioms: `new Foo()->bar()`, `#[\Override]`,
  `#[\NoDiscard]` on important results, and native `array_*` helpers.
- Use `Fga::fake()` for command tests; never call a real backend.
- Do not commit `composer.lock`, `vendor/`, `var/`, or `.composer-cache/`.

## License

MIT. By contributing, you agree that your contributions are licensed under
the same terms as the project.
