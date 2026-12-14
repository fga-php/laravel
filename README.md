# FGA Laravel

Laravel integration for fine-grained authorization (FGA) drivers.

This package provides the backend-neutral Laravel layer:

- a driver manager with `Fga::driver()`, `Fga::extend()`, and `Fga::fake()`;
- `HasFgaIdentity` for Eloquent models;
- zero-config Laravel gate interception for `@can`, `Gate::allows()`, and `$user->can()`;
- generic Artisan commands for evaluations, explanations, and searches.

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

    'gate_interception' => true,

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

`Fga::driver('main')` resolves that entry. `Fga::driver()` resolves the default
driver.

## Usage

### The facade

```php
use Fga\Laravel\Facades\Fga;

Fga::allows($user, 'can_read', $document);
Fga::allows($user, 'can_read', 'document:123');
Fga::allows('user:alice', 'can_read', $document);

$decision = Fga::evaluate($user, 'can_read', $document);

$result = Fga::searchResources(
    $user,
    'can_read',
    'document',
    page: Fga\Page\request(limit: 50),
);

$trace = Fga::explain($user, 'can_read', $document);
$tree = Fga::expand($document, 'can_read');
$set = Fga::accessSet($user, 'can_read', 'document');
```

Models, `Fga\Subject\Subject`, `Fga\Resource\Resource`, and `"type:id"` strings
are accepted where the entity type allows them. A denied permission returns
`false`; backend errors throw typed exceptions from `Fga\Exception\FgaException`.

### Batch evaluations

```php
$result = Fga::evaluateAll(
    [
        Fga::evaluation($user, 'can_read', $document),
        Fga::evaluation($user, 'can_write', $document),
    ],
    semantic: Fga\Evaluation\Batch\BatchSemantic::DenyOnFirstDeny,
);
```

### Contextual tuples

```php
Fga::evaluate(
    $user,
    'can_read',
    $document,
    options: Fga\Options\of(
        contextualTuples: [
            Fga\Options\contextual_tuple($user, 'editor', $document),
        ],
    ),
);
```

Drivers that do not support contextual tuples throw
`Fga\Exception\UnsupportedOperation`.

### Model identity

```php
use Fga\Laravel\Concerns\HasFgaIdentity;

final class Document extends Model
{
    use HasFgaIdentity;
}
```

The trait maps `Document` to the `document` type and the primary key to the
resource ID. Override `fgaType()` when the type name differs.

The trait also provides `fgaSubject()` and `fgaResource()`, plus an access-filtered
query scope:

```php
Document::query()->accessibleBy($user, 'can_read')->latest()->get();
```

With an evaluator that implements `Fga\AccessFilter`, the scope uses the driver's
SQL pushdown. Otherwise, it falls back to `Fga\ResourceSearcher` and a `whereIn`
query.

### Laravel gates and Blade

Gate checks without a matching policy method or explicit gate are delegated to
FGA. The ability name is the FGA action, so no policy class or gate mapping is
needed:

```php
use Illuminate\Support\Facades\Gate;

Gate::forUser($user)->allows('can_read', $document);
$user->can('can_read', $document);
```

```blade
@can('can_read', $document)
    <a href="{{ route('documents.show', $document) }}">Open</a>
@endcan
```

Guests are evaluated as the wildcard subject for `fga.subject_type`
(`user:*` by default), so wildcard grants act as public access. Explicit
`Gate::define()` abilities and policy methods take precedence over FGA.
Disable interception with `'gate_interception' => false` in `config/fga.php`.

### Custom policies

Write a plain Laravel policy when you need local rules on top of FGA:

```php
use Fga\Laravel\Facades\Fga;

final class DocumentPolicy
{
    public function update(User $user, Document $document): bool
    {
        return $document->isDraft() && Fga::allows($user, 'can_write', $document);
    }
}
```

### Artisan commands

```bash
php artisan fga:check user:alice can_read document:123
php artisan fga:explain user:alice can_read document:123
php artisan fga:search-resources user:alice can_read document
php artisan fga:search-subjects document:123 can_read user
```

`--limit` and `--cursor` control pagination on the search commands.

### Testing

```php
$fake = Fga::fake()
    ->allow(
        Fga\Subject\of('user', 'alice'),
        Fga\Action\of('can_read'),
        Fga\Resource\of('document', '123'),
    );

$fake->assertEvaluated(
    Fga\Subject\of('user', 'alice'),
    Fga\Action\of('can_read'),
    Fga\Resource\of('document', '123'),
);
```

`Fga::fake()` replaces the default driver and returns `Fga\Testing\FakeEvaluator`,
which implements every capability contract.

### Custom drivers

```php
use Fga\Laravel\Facades\Fga;

Fga::extend('custom', static fn($app, array $config): Fga\Evaluator => /* ... */);
```

The driver must implement `Fga\Evaluator`. Add any optional capability contracts
(`SubjectSearcher`, `ResourceSearcher`, `ActionSearcher`, `Explainer`, `Expander`,
`AccessFilter`) that the backend supports.

## License

MIT. See [LICENSE](LICENSE).
