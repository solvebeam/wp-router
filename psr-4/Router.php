<?php
/**
 * Router
 *
 * @author    SolveBeam
 * @copyright 2026 SolveBeam
 * @license   GPL-2.0-or-later
 * @package   SolveBeam\WordPressRouter
 */

declare(strict_types=1);

namespace SolveBeam\WordPressRouter;

/**
 * Router class.
 */
final class Router {
	/**
	 * Routes per HTTP method.
	 *
	 * @var array<string, Route[]>
	 */
	private array $routes = [];

	/**
	 * Named routes.
	 *
	 * @var array<string, Route>
	 */
	private array $named_routes = [];

	/**
	 * Request.
	 *
	 * @var Request
	 */
	public Request $request;

	/**
	 * Constructor.
	 *
	 * @param string      $query_var Query var.
	 * @param string|null $base      URL base.
	 */
	public function __construct(
		private readonly string $query_var,
		private readonly ?string $base = null
	) {
		$this->request = new Request();
	}

	/**
	 * Add a route.
	 *
	 * @param Route $route Route.
	 * @return void
	 * @throws \Exception When a route with the same name already exists.
	 */
	public function add_route( Route $route ): void {
		if ( null !== $route->name && isset( $this->named_routes[ $route->name ] ) ) {
			throw new \Exception( "Route '{$route->name}' already exists." );
		}

		$this->routes[ $route->method ][] = $route;

		if ( null !== $route->name ) {
			$this->named_routes[ $route->name ] = $route;
		}
	}

	/**
	 * Setup hooks.
	 *
	 * @return void
	 */
	public function setup(): void {
		if ( null !== $this->base ) {
			\add_action( 'init', $this->add_rewrite_rule( ... ) );
		}

		\add_filter( 'request', $this->request( ... ) );
		\add_filter( 'query_vars', $this->query_vars( ... ) );
		\add_action( 'template_redirect', $this->template_redirect( ... ) );
	}

	/**
	 * Add rewrite rule.
	 *
	 * @return void
	 */
	private function add_rewrite_rule(): void {
		if ( null === $this->base ) {
			return;
		}

		\add_rewrite_rule(
			'^' . $this->base . '/?(.*)$',
			[
				$this->query_var => '$matches[1]',
			],
			'top'
		);
	}

	/**
	 * Match a request.
	 *
	 * @param array<string, mixed> $query_vars Query vars.
	 * @return array<string, mixed>
	 */
	private function request( $query_vars ) {
		if ( ! isset( $query_vars[ $this->query_var ] ) || ! \is_string( $query_vars[ $this->query_var ] ) ) {
			return $query_vars;
		}

		$route = \trim( $query_vars[ $this->query_var ], '/' );

		$this->request->route = $this->find_matched_route( $route );

		/**
		 * Only keep the route query var for matched routes, so public query
		 * vars like `year` or `page` don't turn the main query into an archive.
		 */
		if ( null !== $this->request->route ) {
			return [
				$this->query_var => $query_vars[ $this->query_var ],
			];
		}

		/**
		 * The route query var is set, but no route matches. The `error`
		 * query var makes WordPress respond with its 404 template.
		 */
		return [
			'error' => '404',
		];
	}

	/**
	 * Find matched route.
	 *
	 * @param string $route Route.
	 * @return Route|null
	 */
	private function find_matched_route( string $route ): ?Route {
		$method = isset( $_SERVER['REQUEST_METHOD'] ) && \is_string( $_SERVER['REQUEST_METHOD'] ) ? \sanitize_text_field( \wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : 'GET';

		if ( ! isset( $this->routes[ $method ] ) ) {
			return null;
		}

		foreach ( $this->routes[ $method ] as $route_config ) {
			$route_pattern = RoutePattern::from_route( $route_config->route );

			if ( 1 !== \preg_match( $route_pattern->regex, $route, $matches ) ) {
				continue;
			}

			$route_parameters = [];

			foreach ( $route_pattern->parameter_names as $index => $name ) {
				$route_parameters[ $name ] = $matches[ $index + 1 ];
			}

			$this->request->route_parameters = $route_parameters;

			return $route_config;
		}

		return null;
	}

	/**
	 * Template redirect dispatcher.
	 *
	 * @return void
	 */
	private function template_redirect(): void {
		if ( null === $this->request->route ) {
			return;
		}

		$route = $this->request->route;

		$permission = \call_user_func( $route->permission_callback, $this->request );

		if ( ! $permission ) {
			if ( ! \is_user_logged_in() ) {
				\auth_redirect();
			}

			/**
			 * This library has no translations of its own, so it reuses
			 * the WordPress core string from the `default` text domain.
			 */
			\wp_die(
				\esc_html__( 'Sorry, you are not allowed to access this page.', 'default' ),
				'',
				[
					'response' => 403,
				]
			);
		}

		$result = \call_user_func( $route->request_callback, $this->request );

		while ( \is_callable( $result ) ) {
			$result = \call_user_func( $result, $this->request );
		}
	}

	/**
	 * Add query var.
	 *
	 * @param array<string> $query_vars Query vars.
	 * @return array<string>
	 */
	private function query_vars( $query_vars ) {
		$query_vars[] = $this->query_var;

		return $query_vars;
	}

	/**
	 * Generate URL from named route.
	 *
	 * @param string                    $route_name Route name.
	 * @param array<string, string|int> $params     Route parameters.
	 * @return string
	 * @throws \Exception When the route does not exist.
	 */
	public function url( string $route_name, array $params = [] ): string {
		if ( ! isset( $this->named_routes[ $route_name ] ) ) {
			throw new \Exception( "Route '{$route_name}' not found." );
		}

		$route = $this->named_routes[ $route_name ];

		$merge_tags = [];

		foreach ( $params as $key => $value ) {
			$merge_tags[ '{' . $key . '}' ] = \rawurlencode( (string) $value );
		}

		$url = \strtr( $route->route, $merge_tags );

		return $this->generate_url( $url );
	}

	/**
	 * Generate URL.
	 *
	 * @param string $route Route.
	 * @return string
	 */
	private function generate_url( string $route ): string {
		if ( null !== $this->base && \get_option( 'permalink_structure' ) ) {
			return \user_trailingslashit(
				\home_url( '/' . $this->base . '/' . $route )
			);
		}

		return \add_query_arg(
			[
				$this->query_var => $route,
			],
			\home_url( '/' )
		);
	}
}
