<?php
/**
 * Header template.
 *
 * @author    SolveBeam
 * @copyright 2026 SolveBeam
 * @license   GPL-2.0-or-later
 * @package   SolveBeam\WordPressRouter\Tests
 */

namespace SolveBeam\WordPressRouter\Tests;

?><!DOCTYPE html>
<html <?php \language_attributes(); ?>>
<head>
	<meta charset="<?php \bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php \wp_head(); ?>
	<style>
		.wp-router-test { max-width: 48rem; margin: 2rem auto; padding: 0 1rem; font-family: system-ui, sans-serif; }
		.wp-router-test table { border-collapse: collapse; width: 100%; }
		.wp-router-test th, .wp-router-test td { border: 1px solid #ccc; padding: 0.25rem 0.5rem; text-align: left; }
	</style>
</head>
<body <?php \body_class(); ?>>
<?php \wp_body_open(); ?>
<main class="wp-router-test">
	<p><a href="<?php echo \esc_url( Plugin::router()->url( 'overview' ) ); ?>">&larr; Router test</a></p>

	<h1><?php echo \esc_html( \wp_get_document_title() ); ?></h1>
