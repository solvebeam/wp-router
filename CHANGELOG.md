# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [1.0.0] - 2026-12-09

### Added

- `Router` with a query var and an optional base, built on WordPress rewrite rules, query vars and the `init`, `query_vars`, `request` and `template_redirect` hooks (`Router::setup()`).
- `Route` with an HTTP method, a route pattern with `{name}` placeholders, a permission callback, a request callback and an optional name (`Router::add_route()`).
- `Router::url()` for generating URLs to named routes, with URL-encoded parameters and a fallback to the query var without pretty permalinks or a base.
- `Request::route_parameter()` for reading decoded route parameters.
- `TemplateResponse` with `template()` and `title()` for loading a template and setting the document title. Callable return values of the request callback are called again.
- Logged-out visitors are sent to the login page and logged-in users get a 403 when the permission callback returns `false`.
- Unknown routes respond with a 404. On a match all other query vars are removed, so the main query doesn't turn into an archive.

[unreleased]: https://github.com/solvebeam/wp-router/compare/v1.0.0...HEAD
[1.0.0]: https://github.com/solvebeam/wp-router/releases/tag/v1.0.0
