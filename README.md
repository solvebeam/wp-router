# WordPress Router

Lightweight router for custom URLs in WordPress plugins, such as `/year-end-reconciliation/administrations/1022/2026/`. It builds on WordPress' own rewrite rules, query vars and `template_redirect`, and adds named routes, route parameters, permission callbacks and URL generation.

- [Requirements](#requirements)
- [Installation](#installation)
- [Usage](#usage)
- [How it works](#how-it-works)
- [Bundling in a plugin](#bundling-in-a-plugin)
  - [Jetpack Autoloader](#jetpack-autoloader)
  - [Strauss](#strauss)
  - [Mozart](#mozart)
  - [PHP-Scoper](#php-scoper)
  - [WP-Scoper](#wp-scoper)
- [Development](#development)
- [Alternatives](#alternatives)

## Requirements

- PHP 8.2 or higher
- WordPress

The package has no Composer dependencies.

## Installation

```bash
composer require solvebeam/wp-router
```

## Usage

### Register the router and routes

```php
use SolveBeam\WordPressRouter\Request;
use SolveBeam\WordPressRouter\Route;
use SolveBeam\WordPressRouter\Router;

$router = new Router(
	query_var: 'acme_route',
	base: 'acme'
);

$router->setup();

$router->add_route(
	new Route(
		method: 'GET',
		route: '',
		permission_callback: fn() => \current_user_can( 'manage_options' ),
		request_callback: new OverviewPage(),
		name: 'overview',
	)
);

$router->add_route(
	new Route(
		method: 'GET',
		route: 'invoices/{invoice_id}',
		permission_callback: fn( Request $request ) => \current_user_can( 'manage_options' ),
		request_callback: new InvoicePage(),
		name: 'invoice',
	)
);
```

- `query_var` is the query var that holds the route, for example `?acme_route=invoices/123`.
- `base` is optional. With a base, the router adds the rewrite rule `^acme/?(.*)$`, so pretty URLs like `/acme/invoices/123/` work. Without a base, only the query var URLs work.
- Register the routes before `template_redirect`, for example on `init`.
- Only one route per name is allowed. To serve `GET` and `POST` on the same path, give only one of them a name.

### Flush the rewrite rules

The router adds its rewrite rule on `init`, but WordPress only uses it after the rewrite rules are flushed. The rewrite rules are stored in the database, so flush them where the plugin upgrades its database, for example together with its custom tables and `dbDelta()`. Compare a version option with the plugin's database version and upgrade when they differ:

```php
\register_activation_hook( __FILE__, function () {
	\delete_option( 'acme_db_version' );
} );

\add_action( 'init', function () {
	$db_version = '1.0.0';

	if ( \get_option( 'acme_db_version' ) === $db_version ) {
		return;
	}

	// \dbDelta( … ) for custom tables, if any.

	\flush_rewrite_rules();

	\update_option( 'acme_db_version', $db_version );
}, 20 );
```

- Priority `20` runs after the router has added its rewrite rule on `init`.
- The activation hook clears the version, so the next request flushes the rules. While the plugin is inactive its rewrite rule isn't registered, so any flush in that time, for example saving the permalink settings, removes it from the database. Flushing in the activation hook itself doesn't work: at that point `init` has already run without the router's rewrite rule.
- Change the version whenever the rewrite rule changes, for example a new base. If the base is translated, include it in the compared value, such as `$db_version . '-' . $base`, so a language switch flushes the rules too.

### Handle requests

The request callback receives a `Request` with the matched route and its parameters. The router calls the return value again for as long as it is callable. `TemplateResponse` uses this to load a template and set the document title.

```php
use SolveBeam\WordPressRouter\Request;
use SolveBeam\WordPressRouter\TemplateResponse;

final class InvoicePage {
	public function __invoke( Request $request ): TemplateResponse {
		$invoice_id = (string) $request->route_parameter( 'invoice_id' );

		return ( new TemplateResponse() )
			->template( __DIR__ . '/../templates/invoice.php' )
			->title( \sprintf( 'Invoice %s', $invoice_id ) );
	}
}
```

A callback can also redirect and `exit`, or send JSON with `wp_send_json()`. If it returns nothing, WordPress continues with its normal template loading.

When the permission callback returns `false`, logged-out visitors are sent to the login page and logged-in users get a 403.

### Generate URLs

```php
$router->url( 'overview' );
// https://example.com/acme/

$router->url( 'invoice', [ 'invoice_id' => 123 ] );
// https://example.com/acme/invoices/123/
```

Without pretty permalinks or without a base, the router falls back to `https://example.com/?acme_route=invoices/123`. Parameter values are URL-encoded in `url()` and decoded again by `Request::route_parameter()`.

## How it works

| Hook | What the router does |
| --- | --- |
| `init` | Adds the rewrite rule for the base, if there is one. |
| `query_vars` | Registers the query var. |
| `request` | Matches the route for the HTTP method. On a match it removes all other query vars, so public query vars like `year` or `page` don't turn the main query into an archive. Without a match it sets the `error` query var to `404`, so WordPress responds with its 404 template. |
| `template_redirect` | Checks the permission callback and calls the request callback. |

Route patterns use `{name}` placeholders. Each placeholder matches one path segment (`[^/]+`).

## Bundling in a plugin

When two active plugins each bundle a different version of `solvebeam/wp-router`, PHP loads the class from whichever plugin is first. The other plugin then runs against a version it was not built for. There are two ways to avoid this:

1. **Share the classes and load the newest version**, with the [Jetpack Autoloader](#jetpack-autoloader).
2. **Give each plugin its own copy** in its own namespace, with [Strauss](#strauss), [Mozart](#mozart), [PHP-Scoper](#php-scoper) or [WP-Scoper](#wp-scoper). For example, `SolveBeam\WordPressRouter\Router` becomes `Acme\MyPlugin\Vendor\SolveBeam\WordPressRouter\Router`.

The library is built to be prefixed safely:

- It declares no global functions or constants, only classes in `SolveBeam\WordPressRouter`.
- It calls WordPress and PHP functions fully qualified, like `\add_action()`, so a prefixer has no unqualified calls to resolve.
- It has no translations of its own. The only user-facing string reuses a WordPress core string from the `default` text domain.

The examples below use `Acme\MyPlugin` as the plugin namespace and `vendor-prefixed/` as the output directory.

| Tool | How it runs | Configuration | Prefixed output |
| --- | --- | --- | --- |
| Jetpack Autoloader | Composer plugin | none | no prefixing |
| Strauss | PHAR or dev dependency, from Composer scripts | `extra.strauss` | `vendor-prefixed/` with its own autoloader |
| Mozart | Docker, PHAR, global or dev dependency, from Composer scripts | `extra.mozart` | `vendor-prefixed/` with its own autoloader |
| PHP-Scoper | PHAR or global, as a separate build step | `scoper.inc.php` | a scoped copy of the whole build |
| WP-Scoper | Composer plugin, runs on every install and update | `extra.wp-scoper` | `vendor-prefixed/` with its own autoloader |

### Jetpack Autoloader

[automattic/jetpack-autoloader](https://github.com/Automattic/jetpack-autoloader) does not prefix anything. Every plugin that uses it registers its classes, and the newest version of each package is loaded for all of them. This only works when every plugin that bundles `solvebeam/wp-router` uses the Jetpack Autoloader, and when newer versions stay backwards compatible.

```bash
composer require automattic/jetpack-autoloader solvebeam/wp-router
```

```json
{
	"config": {
		"allow-plugins": {
			"automattic/jetpack-autoloader": true
		}
	}
}
```

```php
require_once __DIR__ . '/vendor/autoload_packages.php';
```

### Strauss

[Strauss](https://github.com/BrianHenryIE/strauss) is a fork of Mozart and the most complete option for WordPress plugins. Its README recommends the PHAR over a Composer dev dependency.

```json
{
	"require": {
		"solvebeam/wp-router": "^1.0"
	},
	"extra": {
		"strauss": {
			"target_directory": "vendor-prefixed",
			"namespace_prefix": "Acme\\MyPlugin\\Vendor\\",
			"classmap_prefix": "Acme_MyPlugin_Vendor_",
			"packages": [
				"solvebeam/wp-router"
			],
			"delete_vendor_packages": true
		}
	},
	"scripts": {
		"prefix-namespaces": [
			"sh -c 'test -f ./bin/strauss.phar || curl -o bin/strauss.phar -L -C - https://github.com/BrianHenryIE/strauss/releases/latest/download/strauss.phar'",
			"@php bin/strauss.phar",
			"@composer dump-autoload"
		],
		"post-install-cmd": [
			"@prefix-namespaces"
		],
		"post-update-cmd": [
			"@prefix-namespaces"
		],
		"post-autoload-dump": [
			"@php bin/strauss.phar include-autoloader"
		]
	}
}
```

Create the `bin/` directory with a `.gitkeep` and add `bin/strauss.phar` to `.gitignore`. `strauss include-autoloader` adds the prefixed autoloader to `vendor/autoload.php`, so the plugin keeps a single include:

```php
require_once __DIR__ . '/vendor/autoload.php';
```

Then use the prefixed classes in the plugin:

```php
use Acme\MyPlugin\Vendor\SolveBeam\WordPressRouter\Router;
```

Notes:

- `delete_vendor_packages` defaults to `false`. With `true`, the unprefixed copy in `vendor/` is removed, so the plugin can't accidentally use it.
- `update_call_sites` defaults to `false`, so Strauss does not rewrite the `use` statements in your own code. Write the prefixed namespace yourself, as in the example above.
- Try a configuration with `php bin/strauss.phar --dry-run` first.

### Mozart

[Mozart](https://github.com/coenjacobs/mozart) is the original tool that Strauss is forked from. It needs PHP 8.2 or higher to run. The docs prefer Docker, the PHAR or a global install over a dev dependency.

```json
{
	"require": {
		"solvebeam/wp-router": "^1.0"
	},
	"extra": {
		"mozart": {
			"dep_namespace": "Acme\\MyPlugin\\Vendor\\",
			"dep_directory": "/vendor-prefixed/",
			"packages": [
				"solvebeam/wp-router"
			]
		}
	},
	"scripts": {
		"post-install-cmd": [
			"mozart compose"
		],
		"post-update-cmd": [
			"mozart compose"
		]
	}
}
```

With `generate_autoloader` (default `true`), Mozart writes its own autoloader:

```php
require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/vendor-prefixed/autoload.php';
```

Notes:

- `delete_vendor_directories` defaults to `true`, so the unprefixed copy is removed from `vendor/`.
- `mozart config` shows the resolved configuration without changing files.
- With Mozart as a dev dependency (`vendor/bin/mozart compose`), the scripts fail under `composer install --no-dev`. Run Mozart globally or with Docker in that case.

### PHP-Scoper

[PHP-Scoper](https://github.com/humbug/php-scoper) is a general PHP tool, not specific to WordPress. It prefixes a complete build, usually the plugin together with its `vendor/` directory, into a separate output directory.

Install it outside the plugin's dependencies, for example with the PHAR, globally (`composer global require humbug/php-scoper`) or with [bamarni/composer-bin-plugin](https://github.com/bamarni/composer-bin-plugin). WordPress' own functions, classes and constants must not be prefixed. Use [sniccowp/php-scoper-wordpress-excludes](https://github.com/snicco/php-scoper-wordpress-excludes) for this:

```bash
composer require --dev sniccowp/php-scoper-wordpress-excludes
```

The build copies the plugin to `build/stage-1/`, installs the production dependencies there and scopes that copy into `build/my-plugin/`. The development dependencies, including the exclude lists, stay in the plugin's own `vendor/`.

`scoper.inc.php`:

```php
<?php

declare(strict_types=1);

use Isolated\Symfony\Component\Finder\Finder;

$read_excludes = fn( string $file ): array => \json_decode(
	\file_get_contents( __DIR__ . '/vendor/sniccowp/php-scoper-wordpress-excludes/generated/' . $file ),
	true
);

return [
	'prefix'             => 'Acme\\MyPlugin\\Vendor',
	'finders'            => [
		Finder::create()->files()->ignoreDotFiles( false )->in( __DIR__ . '/build/stage-1' ),
	],
	'exclude-namespaces' => [
		'Acme\\MyPlugin',
	],
	'exclude-classes'    => $read_excludes( 'exclude-wordpress-classes.json' ),
	'exclude-functions'  => $read_excludes( 'exclude-wordpress-functions.json' ),
	'exclude-constants'  => $read_excludes( 'exclude-wordpress-constants.json' ),
];
```

Build script in `composer.json`:

```json
{
	"scripts": {
		"build": [
			"rm -rf ./build/",
			"rsync --recursive --exclude-from=.distignore --exclude=/vendor/ ./ ./build/stage-1/",
			"composer install --no-dev --prefer-dist --working-dir=./build/stage-1/",
			"php-scoper add-prefix --output-dir=./build/my-plugin/ --force",
			"composer dump-autoload --working-dir=./build/my-plugin/ --classmap-authoritative"
		]
	}
}
```

PHP-Scoper also prefixes the autoload namespaces in `composer.json` and `vendor/composer/installed.json`, so the final `composer dump-autoload` builds a classmap with the prefixed class names. The plugin in `build/my-plugin/` then loads:

```php
require_once __DIR__ . '/vendor/scoper-autoload.php';
```

Notes:

- `exclude-namespaces` keeps the plugin's own namespace as it is. PHP-Scoper still rewrites the plugin's `use SolveBeam\WordPressRouter\…` statements to the prefixed namespace, so your source code keeps the original names and only the build is prefixed.
- Check the result of a single file with `php-scoper inspect path/to/file.php`.
- PHP-Scoper doesn't run from Composer by itself. The `build` script above runs it.

### WP-Scoper

[WP-Scoper](https://github.com/veronalabs/wp-scoper) is a Composer plugin made for WordPress plugins. It runs automatically after every `composer install` and `composer update`.

```bash
composer require --dev veronalabs/wp-scoper
```

```json
{
	"require": {
		"solvebeam/wp-router": "^1.0"
	},
	"config": {
		"allow-plugins": {
			"veronalabs/wp-scoper": true
		}
	},
	"extra": {
		"wp-scoper": {
			"namespace_prefix": "Acme\\MyPlugin\\Vendor",
			"target_directory": "vendor-prefixed",
			"packages": [
				"solvebeam/wp-router"
			]
		}
	}
}
```

The generated autoloader loads the prefixed packages and your own PSR-4 namespace, so `vendor/autoload.php` is not needed at runtime:

```php
require_once __DIR__ . '/vendor-prefixed/autoload.php';
```

Notes:

- `update_call_sites` defaults to `true`, so WP-Scoper rewrites the `use` statements in your own `src/` code. Set it to `false` to keep your source as it is.
- The README suggests committing the prefixed directory and ignoring `vendor/`.
- Try a configuration with `composer wp-scope --dry-run` first.

## Development

The repository contains a test plugin in [`tests/wp-router-test/`](tests/wp-router-test/) with example routes for every feature: route parameters, URL encoding, permission callbacks, `GET` and `POST` on the same path, JSON, redirects and the query var fallback. Run it with [`@wordpress/env`](https://www.npmjs.com/package/@wordpress/env), which needs Docker:

```bash
composer install
npm install
npm run start
```

`wp-env` mounts the repository as `wp-content/plugins/wp-router` and activates the test plugin, which loads the library from `vendor/autoload.php`. Open http://localhost:8890/wp-router-test/ for an overview of the routes, and log in at http://localhost:8890/wp-admin/ with `admin` / `password` for the admin-only route. Changes to the library are live without a restart.

Run WP-CLI in the environment with `npm run wp-env run cli wp …`, and stop it with `npm run stop`.

## Alternatives

Other routers for custom URLs in WordPress:

- [smarteist/wordpress-router](https://github.com/smarteist/wordpress-router) (`hexbit/router`): Laravel-style static router built on AltoRouter and Symfony HttpFoundation, with route groups, controllers and virtual pages.
- [thelevicole/wp-router](https://github.com/thelevicole/wp-router): WordPress plugin with global helper functions like `wp_router_get()`, a capability option per route, an admin panel and Yoast SEO support.
- [jasonagnew/wp-router](https://github.com/jasonagnew/wp-router): WordPress plugin with a global `$wp_router`, named routes, controllers and middleware, on top of WordPress rewrite rules.
- [sformisano/jetrouter](https://github.com/sformisano/jetrouter): regular expression based router with reverse routing, optional parameters and JSON or HTML output. Archived.
- [lucatume/wp-routes](https://web.archive.org/web/2025/https://github.com/lucatume/wp-routes): WordPress plugin that bundles a PHP 5.2 port of klein.php. No longer on GitHub.

### Comparison

| | WordPress Router | smarteist | thelevicole | jasonagnew | JetRouter |
| --- | --- | --- | --- | --- | --- |
| Distribution | Composer library | Composer library | WordPress plugin | WordPress plugin | WordPress plugin, Composer library |
| Runtime dependencies | none | AltoRouter, Symfony HttpFoundation | none | Guzzle | none |
| Matches the request on | `request` | `wp_loaded` | `init` | `parse_request` | `wp_loaded` |
| WordPress rewrite rules and query vars | ✅ | ❌ | ❌ | ✅ | ❌ |
| Named routes and URL generation | ✅ | ✅ | ❌ | ✅ | ✅ |
| Permission check | ✅ permission callback | ❌ | ✅ capability | ✅ middleware | ❌ |
| Global state | none, one instance per plugin | static class | global functions | global `$wp_router` | none |
| PHP | 8.2+ | 7.2+ | 7.2+ | – | – |
| Last change | active | 2021 | 2020 | 2017 | 2023, archived |
