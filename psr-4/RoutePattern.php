<?php
/**
 * Route pattern
 *
 * @author    SolveBeam
 * @copyright 2026 SolveBeam
 * @license   GPL-2.0-or-later
 * @package   SolveBeam\WordPressRouter
 */

declare(strict_types=1);

namespace SolveBeam\WordPressRouter;

/**
 * Route pattern class.
 */
final readonly class RoutePattern {
	/**
	 * Constructor.
	 *
	 * @param string   $regex           Compiled regex pattern.
	 * @param string[] $parameter_names Parameter names in order.
	 */
	public function __construct(
		public string $regex,
		public array $parameter_names,
	) {
	}

	/**
	 * Build from a route definition.
	 *
	 * @param string $route Route definition with {param} placeholders.
	 * @return self
	 * @throws \Exception When the route pattern cannot be built.
	 */
	public static function from_route( string $route ): self {
		$parameter_names = [];

		$pattern = \preg_quote( $route, '#' );

		$pattern = \preg_replace_callback(
			'#\\\{(?P<tag>\w+)\\\}#',
			function ( $matches ) use ( &$parameter_names ) {
				$parameter_names[] = $matches['tag'];

				return '([^/]+)';
			},
			$pattern
		);

		if ( null === $pattern ) {
			throw new \Exception( 'Could not build route pattern.' );
		}

		return new self( '#^' . $pattern . '$#', $parameter_names );
	}
}
