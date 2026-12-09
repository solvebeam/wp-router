<?php
/**
 * Route
 *
 * @author    SolveBeam
 * @copyright 2026 SolveBeam
 * @license   GPL-2.0-or-later
 * @package   SolveBeam\WordPressRouter
 */

declare(strict_types=1);

namespace SolveBeam\WordPressRouter;

use Closure;

/**
 * Route class.
 */
final readonly class Route {
	/**
	 * Permission callback.
	 *
	 * @var Closure
	 */
	public Closure $permission_callback;

	/**
	 * Request callback.
	 *
	 * @var Closure
	 */
	public Closure $request_callback;

	/**
	 * Constructor.
	 *
	 * @param string      $method              HTTP method.
	 * @param string      $route               Route pattern.
	 * @param callable    $permission_callback Permission callback.
	 * @param callable    $request_callback    Request callback.
	 * @param string|null $name                Optional route name.
	 */
	public function __construct(
		public string $method,
		public string $route,
		callable $permission_callback,
		callable $request_callback,
		public ?string $name = null,
	) {
		$this->permission_callback = Closure::fromCallable( $permission_callback );
		$this->request_callback    = Closure::fromCallable( $request_callback );
	}
}
