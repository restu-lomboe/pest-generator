# Changelog

## [2.0.0] - 2026-04-10

### Changed
- Full rewrite in English — all code comments, test names, config labels, and CLI output
- Context-aware test names now describe what the controller method actually does
  - e.g. `allows an authenticated user to list all posts (index)` instead of generic names
- Added Laravel 13 / PHP 8.3 support
- `renderAuthenticatedSuccessTest`: added `withoutMiddleware()` for mutating verbs
  so validation does not cause false failures on happy-path tests
- Web controller `store` / `update` / `destroy` now uses `assertRedirect()` instead
  of `assertStatus(200/204)` — matches Laravel convention
- `resolveExpectedStatus()` is now API-aware; API destroy returns 204, web destroy 302
- Test for unauthenticated access uses clearer phrasing: "redirects guests away from …"
- All four scenario methods (`renderUnauthenticatedTest`, `renderAuthenticatedSuccessTest`,
  `renderValidationTest`, `renderNotFoundTest`) updated for consistency

### Added
- `generateWithContext()` entry point on `PestTestGenerator` — injects resource noun
  before rendering so test names reflect the actual resource (post, user, order, etc.)
- `describeAction()`, `describeValidationAction()`, `describeResource()` helpers
  to keep name-building logic centralised and easy to override

## [1.0.0] - 2025-01-01

### Added
- Initial release
- `pest:generate` and `pest:generate-all` Artisan commands
- `ControllerAnalyzer` using PHP Reflection API
- `RouteAnalyzer` for route mapping
- Multi-scenario test generation
- Laravel 10 / 11 / 12 support
