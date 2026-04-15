# 🧪 developerawam/pest-generator

> Auto-generate **Pest PHP** unit tests from your Laravel controller methods.  
> Ideal for developers who have finished building features but haven't written tests yet.

---

## Requirements

| Dependency | Version |
|------------|---------|
| PHP        | ^8.3    |
| Laravel    | ^10 \| ^11 \| ^12 \| ^13 |
| Pest PHP   | ^2 \| ^3 \| ^4 |

---

## Features

- 🔍 **Auto-scan** all `public` methods on a controller via PHP Reflection
- 🗺️ **Route mapping** — detects the URI, HTTP verb, and middleware from registered routes
- 🧩 **Multiple scenarios** per method: authenticated, unauthenticated, validation, and 404
- 📁 **Bulk generation** — generate tests for every controller in one command
- ⚙️ **Configurable** — customise everything via `config/pest-generator.php`
- 🎯 **80% coverage target** — industry-standard default
- 📝 **Context-aware test names** — names describe what the method actually does

---

## Installation

### 1. Require the package

```bash
composer require developerawam/pest-generator --dev
```

### 2. Make sure Pest is installed

```bash
composer require pestphp/pest --dev --with-all-dependencies
./vendor/bin/pest --init
```

### 3. Publish the config (optional)

```bash
php artisan vendor:publish --tag=pest-generator-config
```

### 4. Publish stubs for customisation (optional)

```bash
php artisan vendor:publish --tag=pest-generator-stubs
```

---

## Usage

### Generate a test for one controller

```bash
php artisan pest:generate PostController
```

```bash
# Sub-directory controller
php artisan pest:generate Api/UserController
```

```bash
# Preview without writing to disk
php artisan pest:generate PostController --dry-run
```

```bash
# Overwrite an existing file
php artisan pest:generate PostController --force
```

### Generate tests for all controllers

```bash
php artisan pest:generate-all
```

```bash
# Limit to a specific directory
php artisan pest:generate-all --path=app/Http/Controllers/Api

# With a matching namespace
php artisan pest:generate-all \
  --path=app/Http/Controllers/Api \
  --namespace=App\\Http\\Controllers\\Api
```

---

## Example Output

For a standard `PostController` with full RESTful methods:

```php
describe('PostController', function () {

    // index()
    test('redirects guests away from listing all posts (index)', ...);
    test('allows an authenticated user to list all posts (index)', ...);

    // store()
    test('redirects guests away from creating a new post (store)', ...);
    test('allows an authenticated user to create a new post (store)', ...);
    test('rejects invalid data when creating a new post (store)', ...);

    // show()
    test('redirects guests away from viewing a single post (show)', ...);
    test('allows an authenticated user to view a single post (show)', ...);
    test('returns 404 when the requested post does not exist (show)', ...);

    // update()
    test('redirects guests away from updating an existing post (update)', ...);
    test('allows an authenticated user to update an existing post (update)', ...);
    test('rejects invalid data when updating an existing post (update)', ...);
    test('returns 404 when the requested post does not exist (update)', ...);

    // destroy()
    test('redirects guests away from deleting an existing post (destroy)', ...);
    test('allows an authenticated user to delete an existing post (destroy)', ...);
    test('returns 404 when the requested post does not exist (destroy)', ...);

});
```

See `examples/PostControllerTest.example.php` for the full rendered output.

---

## Configuration

`config/pest-generator.php`:

```php
return [
    'output_path'          => 'tests/Feature/Http',
    'controller_namespace' => 'App\\Http\\Controllers',
    'controller_path'      => 'app/Http/Controllers',
    'coverage_target'      => 80,

    'auth' => [
        'guard'        => 'web',
        'user_factory' => 'User',
        'user_model'   => 'App\\Models\\User',
    ],

    'scenarios' => [
        'authenticated'   => true,
        'unauthenticated' => true,
        'validation'      => true,
        'not_found'       => true,
    ],

    'overwrite' => false,
];
```

---

## Running Tests

```bash
# Run all tests
./vendor/bin/pest

# With coverage report
./vendor/bin/pest --coverage

# Enforce 80% minimum coverage
./vendor/bin/pest --coverage --min=80

# Only the generated feature tests
./vendor/bin/pest tests/Feature/Http
```

---

## Generated Test Behaviour

| Scenario | Web controller | API controller |
|----------|---------------|----------------|
| Guest access | `assertRedirect(route('login'))` | `assertUnauthorized()` (401) |
| Authenticated `index` / `show` | `assertStatus(200)` | `assertStatus(200)` + JSON structure |
| Authenticated `store` / `update` / `destroy` | `assertRedirect()` | `assertStatus(201/204)` |
| Validation failure | `assertSessionHasErrors()` | `assertUnprocessable()` (422) |
| Resource not found | `assertNotFound()` (404) | `assertNotFound()` (404) |

> Happy-path tests for mutating verbs (`POST`, `PUT`, `PATCH`) use `withoutMiddleware()`
> so validation does not interfere with the controller-level assertion.

---

## Package Structure

```
developerawam/pest-generator/
├── composer.json
├── Pest.php
├── config/
│   └── pest-generator.php
├── src/
│   ├── PestGeneratorServiceProvider.php
│   ├── Analyzers/
│   │   ├── ControllerAnalyzer.php   # Introspects controller via Reflection API
│   │   └── RouteAnalyzer.php        # Maps methods to registered routes
│   ├── Commands/
│   │   ├── GeneratePestTestCommand.php      # pest:generate
│   │   └── GeneratePestTestAllCommand.php   # pest:generate-all
│   ├── Generators/
│   │   └── PestTestGenerator.php    # Core generation logic
│   └── Support/
│       ├── ControllerFinder.php     # Discovers and resolves controller classes
│       └── FileWriter.php           # Writes files to disk safely
├── examples/
│   └── PostControllerTest.example.php
└── tests/
    ├── TestCase.php
    └── PestGeneratorTest.php
```

---

## After Generating

The generated file is a **starting point**. You should:

1. Fill in every `// TODO` comment with data specific to your models and Form Requests
2. Set the correct view name in `assertViewIs('')`
3. Define the expected JSON structure in `assertJsonStructure([])`
4. Add business-logic edge cases that are specific to your application

---

## License

MIT — free for use in any project.

---

Made with ❤️ by [DeveloperAwam](https://developerawam.com)
