# Changelog

All notable changes to `Kirby Middleware` will be documented in this file.

## 2.0.1 - 2026-11-28

- Restore the `version` field in `composer.json`, so Kirby can show the plugin version when it's installed without Composer
- Remove the unused `spatie/ray` dev dependency

## 2.0.0 - 2026-11-28

- **Note:** this release is missing the `version` field in `composer.json`; use 2.0.1
- **Security:** Fix middleware responses (e.g. the `auth` and `guest` redirects) not stopping the request: protected pages were still rendered and sent with a `200` status
- **Security:** Fix middleware exceptions (e.g. a CSRF token mismatch) being thrown only after the page controller ran, so forged requests were still processed
- Run the middleware in the `route:after` hook, once per request, before the page controller and template; the `route:before` and `page.render:before` hooks are no longer used
- Run the middleware for pages returned by custom routes
- Add `ValidatePostSize` to the global middleware: requests larger than `post_max_size` throw a `PostTooLargeException` (HTTP 413) instead of arriving with empty inputs
- Add `ConvertEmptyStringsToNull` to the global middleware (**breaking**: empty inputs are now `null`); skip inputs with the `empty` exceptions option or `ConvertEmptyStringsToNull::except()`
- Extract the shared input-cleaning logic of `TrimStrings` into a `TransformsRequest` base class
- Add Kirby 6 support while retaining Kirby 4 and 5 compatibility
- Require PHP 8.4 or newer and add PHP 8.5 and 8.6 CI coverage
- Upgrade Pest to 5.x and update Composer dependencies to their latest releases
- Update Kirby exception examples and test fixtures to use named arguments on Kirby 5/6 and preserve Kirby 4's legacy syntax
- Add regression tests for router middleware execution and exception messages/status codes
- Update the PHPUnit configuration schema for Pest 5
- Declare Kirby compatibility in Composer and document current and historical support
- Test supported Kirby/PHP combinations with lowest and stable dependencies and check code style in CI
- Remove the unused Panel frontend scaffolding (`package.json`, `resources/index.js`)
- Fix CSRF `exceptions` only checking the first listed path
- Fix wildcard paths (e.g. `webhooks/*`) never matching in CSRF `exceptions` and `Request::urlIs()`
- Simplify CSRF header token detection and add tests for the `X-CSRF`, `X-CSRF-Token` and `X-XSRF-Token` headers
- Document wildcard paths for CSRF `exceptions` and every accepted CSRF field and header in the README
- Validate `composer.json` in CI
- Fix a missing middleware group class causing a PHP error instead of a descriptive exception, and one invalid group preventing the remaining groups from registering

## 1.3.0 - 2025-08-20

- Update plugin prefix to `beebmx.middleware`

## 1.2.0 - 2025-06-18

- Added support for Kirby@5.x
- Upgrade to pest@3.x
- Update github actions

## 1.1.0 - 2024-09-06

- Added new auth middleware
- Added new guest middleware

## 1.0.4 - 2024-07-04

- Delegate hook to Middleware facade

## 1.0.3 - 2024-07-01

- Automatic send response in `page.render:before` hook

## 1.0.2 - 2024-06-28

- Update composer description

## 1.0.1 - 2024-06-28

- Removed unnecessary files for production
- Updated README for the new middleware use

## 1.0.0 - 2024-06-27

- Initial release
