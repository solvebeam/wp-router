<?php
/**
 * Footer template.
 *
 * @author    SolveBeam
 * @copyright 2026 SolveBeam
 * @license   GPL-2.0-or-later
 * @package   SolveBeam\WordPressRouter\Tests
 */

namespace SolveBeam\WordPressRouter\Tests;

$wp_router_test_request = Plugin::router()->request;

?>
	<h2>Request</h2>

	<table>
		<tr>
			<th>Method</th>
			<td><?php echo \esc_html( $wp_router_test_request->route->method ?? '' ); ?></td>
		</tr>
		<tr>
			<th>Route</th>
			<td><code><?php echo \esc_html( $wp_router_test_request->route->route ?? '' ); ?></code></td>
		</tr>
		<tr>
			<th>Name</th>
			<td><?php echo \esc_html( $wp_router_test_request->route->name ?? '' ); ?></td>
		</tr>
		<?php foreach ( $wp_router_test_request->route_parameters as $wp_router_test_key => $wp_router_test_value ) : ?>
			<tr>
				<th><code>{<?php echo \esc_html( $wp_router_test_key ); ?>}</code></th>
				<td>
					raw <code><?php echo \esc_html( $wp_router_test_value ); ?></code>,
					decoded <code><?php echo \esc_html( (string) $wp_router_test_request->route_parameter( $wp_router_test_key ) ); ?></code>
				</td>
			</tr>
		<?php endforeach; ?>
	</table>
</main>
<?php \wp_footer(); ?>
</body>
</html>
