# FGA Laravel

Laravel integration for fine-grained authorization (FGA) drivers.

This package provides the backend-neutral Laravel layer:

- a driver manager with `Fga::driver()`, `Fga::extend()`, and `Fga::fake()`;
- `HasFgaIdentity` for Eloquent models;
- an `FgaPolicy` base class;
- config-driven gates;
- generic Artisan commands for checks, explanations, and lists.

Install a driver package for the actual authorization backend. For example,
[`fga-php/melange-laravel`](https://github.com/fga-php/melange-laravel) adds the
PostgreSQL-native Melange driver and its schema workflow.

## Requirements

- PHP 8.5 or 8.6
- Laravel 12 or 13 (`illuminate/*`)
- An FGA driver package, or a custom driver registered with `Fga::extend()`

## Installation

```bash
composer require fga-php/laravel
```

If you use Melange, install its Laravel package instead; it requires this
package automatically:

```bash
composer require fga-php/melange-laravel
```

## Configuration

```php
// config/fga.php
return [
    'default' => env('FGA_DRIVER', 'melange'),

    'drivers' => [
        // Driver packages merge their defaults here.
    ],

    'gates' => [
        'can_read' => 'can_read',
    ],

    'subject_type' => 'user',
];
```

Each driver entry selects a driver and passes the rest of its values to that
driver's factory:

```php
'drivers' => [
    'main' => [
        'driver' => 'melange',
        'connection' => 'pgsql',
    ],
],
```

`Fga::driver('main')` resolves that entry. `Fga::checker()` resolves the default
driver.

## Usage

### The facade

```php
use Fga\Laravel\Facades\Fga;

Fga::check($user, 'can_read', $document);
Fga::check($user, 'can_read', 'document:123');
Fga::check('user:alice', 'can_read', $document);
```

Models, `Fga\ObjectRef\ObjectRef` instances, and `"type:id"` strings are accepted
on both sides of the check. A denied permission returns `false`; backend errors
throw typed exceptions from `Fga\Exception\FgaException`.

### Model identity

```php
use Fga\Laravel\Concerns\HasFgaIdentity;

final class Document extends Model
{
    use HasFgaIdentity;
}
```

The trait maps `Document` to the `document` type and the primary key to the
object ID. Override `fgaType()` when the type name differs.

### Policies

```php
use Fga\Laravel\Policies\FgaPolicy;

final class DocumentPolicy extends FgaPolicy
{
    public function view(User $user, Document $document): bool
    {
        return $this->allows($user, 'can_read', $document);
    }

    public function update(User $user, Document $document): bool
    {
        return $this->allows($user, 'can_write', $document);
    }
}
```

### Gates

```php
'gates' => [
    'can_read' => 'can_read',
],
```

```blade
@can('can_read', $document)
    ...
@endcan
```

### Filtering queries

Drivers that implement `Fga\AccessFilter` can embed the accessible objects in a
query:

```php
$documents = Document::query()
    ->accessibleBy($user, 'can_read')
    ->latest()
    ->paginate();
```

### Bulk checks

```php
use Fga\Check;
use Fga\Laravel\Facades\Fga;

$results = Fga::checkBulk([
    Check\request($user->fgaObject(), 'can_read', $document->fgaObject()),
    Check\request($user->fgaObject(), 'can_write', $document->fgaObject()),
]);
```

### Explain and list

```php
use Fga\Page;
use Fga\Laravel\Facades\Fga;

$trace = Fga::explain($user, 'can_read', $document);
$tree = Fga::expand($document, 'viewer');
$page = Fga::listObjects($user, 'can_read', 'document', Page\of(50));
```

### Custom drivers

```php
use Fga\Laravel\Facades\Fga;

Fga::extend('custom', static fn (Application $app, array $config): Checker => new CustomChecker($config));
```

## Commands

| Command | Description |
| --- | --- |
| `php artisan fga:check user:alice can_read document:123` | Check one permission. |
| `php artisan fga:explain user:alice can_read document:123` | Explain a decision (`--json` for the wire trace). |
| `php artisan fga:list-objects user:alice can_read document` | List accessible object IDs. |
| `php artisan fga:list-subjects document:123 can_read user` | List subjects with access. |

## Testing

Swap the checker for the in-memory fake:

```php
use Fga\Laravel\Facades\Fga;

Fga::fake()->allow($user->fgaObject(), 'can_read', $document->fgaObject());

$this->assertTrue(Fga::check($user, 'can_read', $document));
```

The fake defaults to deny and records checks. `assertChecked()` and
`assertCheckCount()` are available.

## License

MIT. See [LICENSE](LICENSE).
