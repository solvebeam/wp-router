<?php
/**
 * Admin template.
 *
 * @author    SolveBeam
 * @copyright 2026 SolveBeam
 * @license   GPL-2.0-or-later
 * @package   SolveBeam\WordPressRouter\Tests
 */

namespace SolveBeam\WordPressRouter\Tests;

require __DIR__ . '/header.php';

?>
	<p>
		You can see this page because you have the <code>manage_options</code> capability.
		Logged-out visitors are sent to the login page, other users get a 403.
	</p>
<?php

require __DIR__ . '/footer.php';
