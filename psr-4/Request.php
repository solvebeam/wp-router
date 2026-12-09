<?php
/**
 * Request
 *
 * @author    SolveBeam
 * @copyright 2026 SolveBeam
 * @license   GPL-2.0-or-later
 * @package   SolveBeam\WordPressRouter
 */

declare(strict_types=1);

namespace SolveBeam\WordPressRouter;

/**
 * Request class.
 */
final class Request {
	/**
	 * Matched route.
	 *
	 * @var Route|null
	 */
	public ?Route $route = null;

	/**
	 * Route parameters extracted from the URL pattern.
	 *
	 * @var array<string, string>
	 */
	public array $route_parameters = [];

	/**
	 * Get a route parameter.
	 *
	 * @param string $key Route parameter key.
	 * @return string|null
	 */
	public function route_parameter( string $key ): ?string {
		$value = $this->route_parameters[ $key ] ?? null;

		return null === $value ? null : \rawurldecode( $value );
	}
}
