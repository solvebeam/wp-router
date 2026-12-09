<?php
/**
 * Item template.
 *
 * @author    SolveBeam
 * @copyright 2026 SolveBeam
 * @license   GPL-2.0-or-later
 * @package   SolveBeam\WordPressRouter\Tests
 */

namespace SolveBeam\WordPressRouter\Tests;

$wp_router_test_item_id = (int) Plugin::router()->request->route_parameter( 'item_id' );

require __DIR__ . '/header.php';

?>
	<p>
		<a href="<?php echo \esc_url( Plugin::router()->url( 'item', [ 'item_id' => $wp_router_test_item_id - 1 ] ) ); ?>">&larr; Previous item</a>
		|
		<a href="<?php echo \esc_url( Plugin::router()->url( 'item', [ 'item_id' => $wp_router_test_item_id + 1 ] ) ); ?>">Next item &rarr;</a>
	</p>
<?php

require __DIR__ . '/footer.php';
