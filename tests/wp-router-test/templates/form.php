<?php
/**
 * Form template.
 *
 * @author    SolveBeam
 * @copyright 2026 SolveBeam
 * @license   GPL-2.0-or-later
 * @package   SolveBeam\WordPressRouter\Tests
 */

namespace SolveBeam\WordPressRouter\Tests;

// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only displays the message from the redirect.
$wp_router_test_message = isset( $_GET['message'] ) && \is_string( $_GET['message'] ) ? \sanitize_text_field( \wp_unslash( $_GET['message'] ) ) : '';

require __DIR__ . '/header.php';

?>
	<?php if ( '' !== $wp_router_test_message ) : ?>
		<p><strong>The POST route received:</strong> <?php echo \esc_html( $wp_router_test_message ); ?></p>
	<?php endif; ?>

	<form method="post" action="<?php echo \esc_url( Plugin::router()->url( 'form' ) ); ?>">
		<?php \wp_nonce_field( 'wp_router_test_form' ); ?>

		<p>
			<label for="wp-router-test-message">Message</label>
			<input type="text" id="wp-router-test-message" name="message">
		</p>

		<p>
			<button type="submit">Send</button>
		</p>
	</form>
<?php

require __DIR__ . '/footer.php';
