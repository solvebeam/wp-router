<?php
/**
 * Template Response
 *
 * @author    SolveBeam
 * @copyright 2026 SolveBeam
 * @license   GPL-2.0-or-later
 * @package   SolveBeam\WordPressRouter
 */

declare(strict_types=1);

namespace SolveBeam\WordPressRouter;

/**
 * Template response renders a template with optional title.
 */
final class TemplateResponse {
	/**
	 * Template file path.
	 *
	 * @var string
	 */
	private string $template = '';

	/**
	 * Page title.
	 *
	 * @var string
	 */
	private string $title = '';

	/**
	 * Set template path.
	 *
	 * @param string $template Template file path.
	 * @return self
	 */
	public function template( string $template ): self {
		$this->template = $template;

		return $this;
	}

	/**
	 * Set page title.
	 *
	 * @param string $title Page title.
	 * @return self
	 */
	public function title( string $title ): self {
		$this->title = $title;

		return $this;
	}

	/**
	 * Send the response.
	 *
	 * @return void
	 */
	public function __invoke(): void {
		if ( '' !== $this->title ) {
			\add_filter(
				'document_title_parts',
				/**
				 * Add the page title to the document title parts.
				 *
				 * @param array<string, string> $parts Document title parts.
				 * @return array<string|int, string>
				 */
				function ( array $parts ): array {
					\array_unshift( $parts, $this->title );

					return $parts;
				}
			);
		}

		if ( '' !== $this->template ) {
			\add_filter(
				'template_include',
				fn() => $this->template
			);
		}
	}
}
