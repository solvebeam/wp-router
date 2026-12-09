<?php
/**
 * Plugin Name: WordPress Router Test
 * Description: Test plugin with example routes for the solvebeam/wp-router library.
 * Version: 1.0.0
 * Requires PHP: 8.2
 * Author: SolveBeam
 * License: GPL-2.0-or-later
 *
 * @author    SolveBeam
 * @copyright 2026 SolveBeam
 * @license   GPL-2.0-or-later
 * @package   SolveBeam\WordPressRouter\Tests
 */

declare(strict_types=1);

namespace SolveBeam\WordPressRouter\Tests;

use SolveBeam\WordPressRouter\Request;
use SolveBeam\WordPressRouter\Route;
use SolveBeam\WordPressRouter\Router;
use SolveBeam\WordPressRouter\TemplateResponse;

if ( ! \defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The library is mounted at `wp-content/plugins/wp-router` by `.wp-env.json`.
 * Fall back to a checkout next to this plugin, for use outside wp-env.
 */
$wp_router_test_autoload = \WP_PLUGIN_DIR . '/wp-router/vendor/autoload.php';

if ( ! \is_readable( $wp_router_test_autoload ) ) {
	$wp_router_test_autoload = \dirname( __DIR__, 2 ) . '/vendor/autoload.php';
}

if ( ! \is_readable( $wp_router_test_autoload ) ) {
	\add_action(
		'admin_notices',
		function () {
			echo '<div class="notice notice-error"><p>';
			echo \esc_html( 'WordPress Router Test: run `composer install` in the wp-router repository.' );
			echo '</p></div>';
		}
	);

	return;
}

require_once $wp_router_test_autoload;

/**
 * Plugin.
 */
final class Plugin {
	/**
	 * Router.
	 *
	 * @var Router|null
	 */
	private static ?Router $router = null;

	/**
	 * Get the router.
	 *
	 * @return Router
	 */
	public static function router(): Router {
		return self::$router ??= new Router(
			query_var: 'wp_router_test_route',
			base: 'wp-router-test'
		);
	}

	/**
	 * Template response for a template in this plugin.
	 *
	 * @param string $name  Template name, without extension.
	 * @param string $title Document title.
	 * @return TemplateResponse
	 */
	public static function template( string $name, string $title ): TemplateResponse {
		return ( new TemplateResponse() )
			->template( __DIR__ . '/templates/' . $name . '.php' )
			->title( $title );
	}
}

\register_activation_hook(
	__FILE__,
	function () {
		\update_option( 'wp_router_test_flush_rewrite_rules', true );
	}
);

\add_action(
	'init',
	function () {
		if ( \get_option( 'wp_router_test_flush_rewrite_rules' ) ) {
			// phpcs:ignore WordPressVIPMinimum.Functions.RestrictedFunctions.flush_rewrite_rules_flush_rewrite_rules -- Only once, after activation.
			\flush_rewrite_rules();

			\delete_option( 'wp_router_test_flush_rewrite_rules' );
		}
	},
	20
);

Plugin::router()->setup();

\add_action(
	'init',
	function () {
		$router = Plugin::router();

		$router->add_route(
			new Route(
				method: 'GET',
				route: '',
				permission_callback: '__return_true',
				request_callback: fn() => Plugin::template( 'overview', 'Router test' ),
				name: 'overview',
			)
		);

		$router->add_route(
			new Route(
				method: 'GET',
				route: 'items/{item_id}',
				permission_callback: '__return_true',
				request_callback: fn( Request $request ) => Plugin::template(
					'item',
					\sprintf( 'Item %s', (string) $request->route_parameter( 'item_id' ) )
				),
				name: 'item',
			)
		);

		$router->add_route(
			new Route(
				method: 'GET',
				route: 'search/{term}',
				permission_callback: '__return_true',
				request_callback: fn( Request $request ) => Plugin::template(
					'search',
					\sprintf( 'Search: %s', (string) $request->route_parameter( 'term' ) )
				),
				name: 'search',
			)
		);

		/**
		 * Routes with non-ASCII characters in the route definition itself.
		 * Browsers send these percent-encoded as UTF-8 bytes.
		 */
		$router->add_route(
			new Route(
				method: 'GET',
				route: 'café',
				permission_callback: '__return_true',
				request_callback: fn() => Plugin::template( 'search', 'Café' ),
				name: 'cafe',
			)
		);

		$router->add_route(
			new Route(
				method: 'GET',
				route: '🎉/{term}',
				permission_callback: '__return_true',
				request_callback: fn( Request $request ) => Plugin::template(
					'search',
					\sprintf( '🎉 %s', (string) $request->route_parameter( 'term' ) )
				),
				name: 'party',
			)
		);

		$router->add_route(
			new Route(
				method: 'GET',
				route: 'admin',
				permission_callback: fn() => \current_user_can( 'manage_options' ),
				request_callback: fn() => Plugin::template( 'admin', 'Admin only' ),
				name: 'admin',
			)
		);

		$router->add_route(
			new Route(
				method: 'GET',
				route: 'form',
				permission_callback: '__return_true',
				request_callback: fn() => Plugin::template( 'form', 'Form' ),
				name: 'form',
			)
		);

		$router->add_route(
			new Route(
				method: 'POST',
				route: 'form',
				permission_callback: '__return_true',
				request_callback: function () use ( $router ) {
					\check_admin_referer( 'wp_router_test_form' );

					$message = isset( $_POST['message'] ) && \is_string( $_POST['message'] ) ? \sanitize_text_field( \wp_unslash( $_POST['message'] ) ) : '';

					\wp_safe_redirect(
						\add_query_arg(
							'message',
							\rawurlencode( $message ),
							$router->url( 'form' )
						),
						303
					);

					exit;
				},
			)
		);

		$router->add_route(
			new Route(
				method: 'GET',
				route: 'json/{id}',
				permission_callback: '__return_true',
				request_callback: function ( Request $request ) {
					\wp_send_json(
						[
							'route'            => $request->route?->route,
							'route_parameters' => $request->route_parameters,
							'id'               => $request->route_parameter( 'id' ),
						]
					);
				},
				name: 'json',
			)
		);

		$router->add_route(
			new Route(
				method: 'GET',
				route: 'redirect',
				permission_callback: '__return_true',
				request_callback: function () use ( $router ) {
					\wp_safe_redirect( $router->url( 'overview' ) );

					exit;
				},
				name: 'redirect',
			)
		);
	}
);
