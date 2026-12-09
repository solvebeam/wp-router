<?php
/**
 * Overview template.
 *
 * @author    SolveBeam
 * @copyright 2026 SolveBeam
 * @license   GPL-2.0-or-later
 * @package   SolveBeam\WordPressRouter\Tests
 */

namespace SolveBeam\WordPressRouter\Tests;

$wp_router_test_router = Plugin::router();

$wp_router_test_links = [
	'Item with parameter'                     => $wp_router_test_router->url( 'item', [ 'item_id' => 42 ] ),
	'Parameter with spaces and special chars' => $wp_router_test_router->url( 'search', [ 'term' => 'hello world & más' ] ),
	'Parameter with accents'                  => $wp_router_test_router->url( 'search', [ 'term' => 'crème brûlée' ] ),
	'Parameter with emoji'                    => $wp_router_test_router->url( 'search', [ 'term' => 'pizza 🍕' ] ),
	'JSON response with emoji parameter'      => $wp_router_test_router->url( 'json', [ 'id' => '👍🏽' ] ),
	'Accent in route definition'              => $wp_router_test_router->url( 'cafe' ),
	'Emoji in route definition'               => $wp_router_test_router->url( 'party', [ 'term' => 'ëáëï' ] ),
	'Admin only (permission callback)'        => $wp_router_test_router->url( 'admin' ),
	'Form (GET and POST on the same path)'    => $wp_router_test_router->url( 'form' ),
	'JSON response'                           => $wp_router_test_router->url( 'json', [ 'id' => 7 ] ),
	'Redirect back to this page'              => $wp_router_test_router->url( 'redirect' ),
	'Query var fallback'                      => \add_query_arg( 'wp_router_test_route', 'items/42', \home_url( '/' ) ),
	'Unknown route (404)'                     => \home_url( '/wp-router-test/does-not-exist/' ),
];

require __DIR__ . '/header.php';

?>
	<p>Routes registered by the <code>wp-router-test</code> plugin. URLs are generated with <code>Router::url()</code>.</p>

	<p>The link text shows the decoded URL, so accents and emoji are readable. The <code>href</code> keeps the percent-encoded URL from <code>Router::url()</code>.</p>

	<ul>
		<?php foreach ( $wp_router_test_links as $wp_router_test_label => $wp_router_test_url ) : ?>
			<li>
				<?php echo \esc_html( $wp_router_test_label ); ?>:
				<a href="<?php echo \esc_url( $wp_router_test_url ); ?>"><code><?php echo \esc_html( \rawurldecode( $wp_router_test_url ) ); ?></code></a>
			</li>
		<?php endforeach; ?>
	</ul>
<?php

require __DIR__ . '/footer.php';
