<?php
/**
 * Tests for separator output safety.
 *
 * The separator stored in block markup and a separator supplied by a developer
 * filter go through the same sanitizer: one rule, one allowlist.
 *
 * @package BreadcrumbBlock\Tests
 */

namespace BreadcrumbBlock\Tests;

use Brain\Monkey;

/**
 * Block attribute sanitizing and filter supplied input.
 */
class SeparatorSecurityTest extends TestCase {

	/**
	 * Render the block and return its full markup.
	 *
	 * @param string $separator The stored separator attribute.
	 * @return string
	 */
	private function render_block_markup( string $separator ): string {
		$this->stub_query_conditionals( [ 'is_home' ] );
		Monkey\Functions\when( 'home_url' )->justReturn( 'http://example.org/' );
		Monkey\Functions\when( 'single_post_title' )->justReturn( 'Blog' );
		Monkey\Functions\when( 'get_block_wrapper_attributes' )->justReturn( '' );

		return \BreadcrumbBlock\breadcrumb_block_render_block(
			[
				'gap'       => '.4em',
				'separator' => $separator,
				'labels'    => [],
			],
			'',
			new \WP_Block()
		);
	}

	/**
	 * Render the block and return the markup inside its separator span.
	 *
	 * @param string $separator The stored separator attribute.
	 * @return string
	 */
	private function block_separator_markup( string $separator ): string {
		$markup = $this->render_block_markup( $separator );

		if ( ! preg_match( '#<span class="sep"(?: aria-hidden="true")?>(.*?)</span>#s', $markup, $matches ) ) {
			return '';
		}

		return $matches[1];
	}

	/**
	 * Return the full trail markup with a separator supplied through
	 * breadcrumb_block_get_args.
	 *
	 * @param string $separator The filter-supplied separator.
	 * @return string
	 */
	private function filter_trail_markup( string $separator ): string {
		$this->stub_query_conditionals( [ 'is_home' ] );
		Monkey\Functions\when( 'home_url' )->justReturn( 'http://example.org/' );
		Monkey\Functions\when( 'single_post_title' )->justReturn( 'Blog' );
		$this->override_apply_filters(
			static function ( $hook_name, $value ) use ( $separator ) {
				if ( 'breadcrumb_block_get_args' === $hook_name ) {
					$value['separator'] = $separator;
				}

				return $value;
			}
		);

		return \BreadcrumbBlock\Breadcrumbs::get_instance()->get_breadcrumb_trail( [ 'separator' => '/' ] );
	}

	/**
	 * Return a separator supplied through breadcrumb_block_get_args.
	 *
	 * @param string $separator The filter-supplied separator.
	 * @return string
	 */
	private function filter_separator_markup( string $separator ): string {
		$markup = $this->filter_trail_markup( $separator );

		if ( ! preg_match( '#<span class="sep"(?: aria-hidden="true")?>(.*?)</span>#s', $markup, $matches ) ) {
			return '';
		}

		return $matches[1];
	}

	/**
	 * Build a drawable SVG separator of an exact byte length.
	 *
	 * @param int $length The wanted length in bytes.
	 * @return string
	 */
	private function separator_of_length( int $length ): string {
		$prefix  = '<svg><path d="';
		$suffix  = '"/></svg>';
		$padding = max( 0, $length - strlen( $prefix ) - strlen( $suffix ) );

		return $prefix . str_repeat( 'M', $padding ) . $suffix;
	}

	/**
	 * The escaped form of a text value, the way the trail escapes a separator.
	 *
	 * @param string $text The text.
	 * @return string
	 */
	private function escaped( string $text ): string {
		return htmlspecialchars( $text, ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8', false );
	}

	/**
	 * The SVG values the editor stores, read from the preset source.
	 *
	 * @return string[]
	 */
	private function editor_preset_values(): array {
		$source = (string) file_get_contents( dirname( __DIR__, 2 ) . '/src/separators.js' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reading the editor source in a unit test.

		preg_match_all( "/value:\s*'([^']+)'/", $source, $matches );

		return array_values(
			array_filter(
				$matches[1],
				static fn ( $value ) => str_starts_with( $value, '<svg' )
			)
		);
	}

	/**
	 * Every SVG preset the editor offers must render as an icon.
	 *
	 * @return void
	 */
	public function test_shipped_svg_presets_render_as_svg() {
		$presets = $this->editor_preset_values();

		$this->assertCount( 3, $presets );

		foreach ( $presets as $preset ) {
			$markup = $this->block_separator_markup( $preset );

			$this->assertStringContainsString( '<svg', $markup, 'preset: ' . $preset );
			$this->assertStringNotContainsString( $this->escaped( '<svg' ), $markup, 'preset: ' . $preset );
		}
	}

	/**
	 * A preset saved with whitespace between its tags still renders as an icon.
	 *
	 * @return void
	 */
	public function test_legacy_preset_with_whitespace_renders_as_svg() {
		$presets = $this->editor_preset_values();
		$legacy  = (string) preg_replace( '/></', '>    <', $presets[0] );

		$markup = $this->block_separator_markup( $legacy );

		$this->assertStringContainsString( '<svg', $markup );
		$this->assertStringNotContainsString( $this->escaped( '<svg' ), $markup );
	}

	/**
	 * Free HTML in the stored separator attribute must not reach the page.
	 *
	 * @return void
	 */
	public function test_markup_separator_is_escaped() {
		$markup = $this->block_separator_markup( '<script>alert(1)</script>' );

		$this->assertStringNotContainsString( '<script', $markup );
		$this->assertStringContainsString( $this->escaped( '<script>' ), $markup );
	}

	/**
	 * An SVG stored in the block markup keeps its safe drawing attributes.
	 *
	 * @return void
	 */
	public function test_stored_custom_svg_renders_as_svg() {
		$svg = '<svg xmlns="http://www.w3.org/2000/svg" width="1em" height="1em" viewBox="0 0 16 16" role="img" aria-label="Next"><path fill="none" stroke="currentColor" d="M1 1 L7 7" /></svg>';

		$markup = $this->block_separator_markup( $svg );

		$this->assertStringContainsString( '<svg', $markup );
		$this->assertStringContainsString( 'role="img"', $markup );
		$this->assertStringContainsString( 'aria-label="Next"', $markup );
		$this->assertStringContainsString( 'stroke="currentColor"', $markup );
		$this->assertStringContainsString( 'd="M1 1 L7 7"', $markup );
		$this->assertStringNotContainsString( $this->escaped( '<svg' ), $markup );
	}

	/**
	 * A custom SVG without any attribute on the root element still draws.
	 *
	 * The check for drawable content must not read past the end of the root
	 * tag, or the first drawing element is swallowed and the separator is
	 * shown as text instead of an icon.
	 *
	 * @return void
	 */
	public function test_stored_minimal_svg_renders_as_svg() {
		$svg = '<svg><path d="M2 2 L8 8"/></svg>';

		$markup = $this->block_separator_markup( $svg );

		$this->assertStringContainsString( '<svg', $markup );
		$this->assertStringContainsString( 'd="M2 2 L8 8"', $markup );
		$this->assertStringNotContainsString( $this->escaped( '<svg' ), $markup );
	}

	/**
	 * A minimal SVG with a group and a path still draws.
	 *
	 * @return void
	 */
	public function test_stored_minimal_svg_with_a_group_renders_as_svg() {
		$svg = '<svg><g><path d="M2 2 L8 8"/></g></svg>';

		$markup = $this->block_separator_markup( $svg );

		$this->assertStringContainsString( '<svg', $markup );
		$this->assertStringContainsString( 'd="M2 2 L8 8"', $markup );
		$this->assertStringNotContainsString( $this->escaped( '<svg' ), $markup );
	}

	/**
	 * An SVG that draws nothing is shown as text, the way the editor preview
	 * shows it: the preview and the front end must agree.
	 *
	 * @return void
	 */
	public function test_stored_title_only_svg_is_not_drawn() {
		$svg = '<svg><title>Next</title></svg>';

		$markup = $this->block_separator_markup( $svg );

		$this->assertStringNotContainsString( '<svg', $markup );
		$this->assertStringContainsString( $this->escaped( $svg ), $markup );
	}

	/**
	 * Dangerous markup is removed from an SVG stored in the block markup.
	 *
	 * @return void
	 */
	public function test_stored_custom_svg_removes_dangerous_markup() {
		$svg = '<svg xmlns="http://www.w3.org/2000/svg" width="1em" height="1em" viewBox="0 0 16 16" onload="alert(1)"><script>alert(1)</script><a href="https://example.com"><path d="M8 8" /></a><path style="fill:red" d="M1 1 L7 7" /></svg>';

		$markup = $this->block_separator_markup( $svg );

		$this->assertStringContainsString( '<svg', $markup );
		$this->assertStringContainsString( 'd="M1 1 L7 7"', $markup );
		$this->assertStringNotContainsString( '<script', $markup );
		$this->assertStringNotContainsString( 'onload', $markup );
		$this->assertStringNotContainsString( '<a', $markup );
		$this->assertStringNotContainsString( 'href', $markup );
		$this->assertStringNotContainsString( 'style=', $markup );
	}

	/**
	 * A stored SVG can not bring a class name into the page.
	 *
	 * @return void
	 */
	public function test_stored_svg_drops_the_class_attribute() {
		$svg = '<svg xmlns="http://www.w3.org/2000/svg" class="site-logo" width="1em" height="1em" viewBox="0 0 16 16"><path d="M1 1 L7 7" /></svg>';

		$markup = $this->block_separator_markup( $svg );

		$this->assertStringContainsString( '<svg', $markup );
		$this->assertStringNotContainsString( 'class=', $markup );
	}

	/**
	 * A stored SVG can not bring text content into the separator.
	 *
	 * @return void
	 */
	public function test_stored_svg_drops_text_elements() {
		$svg = '<svg xmlns="http://www.w3.org/2000/svg" width="1em" height="1em" viewBox="0 0 16 16"><text x="1" y="2">Hello</text><path d="M1 1 L7 7" /></svg>';

		$markup = $this->block_separator_markup( $svg );

		$this->assertStringContainsString( '<svg', $markup );
		$this->assertStringNotContainsString( '<text', $markup );
		$this->assertStringNotContainsString( 'Hello', $markup );
	}

	/**
	 * The stored attribute and a filter supplied value follow the same rules.
	 *
	 * @return void
	 */
	public function test_stored_and_filter_supplied_separators_use_the_same_rules() {
		$svg = '<svg xmlns="http://www.w3.org/2000/svg" width="1em" height="1em" viewBox="0 0 16 16" onload="alert(1)"><script>alert(1)</script><path style="fill:red" d="M1 1 L7 7" /></svg>';

		$stored   = $this->block_separator_markup( $svg );
		$filtered = $this->filter_separator_markup( $svg );

		$this->assertSame( $stored, $filtered );
		$this->assertStringContainsString( '<svg', $stored );
		$this->assertStringNotContainsString( 'onload', $stored );
	}

	/**
	 * A shortcode in the stored separator must not survive into the block output.
	 *
	 * @return void
	 */
	public function test_shortcode_separator_is_neutralised() {
		$markup = $this->block_separator_markup( '[gallery ids=1]' );

		$this->assertStringNotContainsString( '[', $markup );
		$this->assertStringContainsString( '&#91;gallery', $markup );
	}

	/**
	 * A shortcode in the text of a stored SVG is neutralised as well.
	 *
	 * @return void
	 */
	public function test_shortcode_in_stored_svg_is_neutralised() {
		$svg = '<svg xmlns="http://www.w3.org/2000/svg" width="1em" height="1em" viewBox="0 0 16 16"><title>[gallery]</title><path d="M1 1 L7 7" /></svg>';

		$markup = $this->block_separator_markup( $svg );

		$this->assertStringNotContainsString( '[', $markup );
		$this->assertStringContainsString( '&#91;gallery', $markup );
	}

	/**
	 * A text separator written as an entity keeps rendering as that character.
	 *
	 * @return void
	 */
	public function test_entity_separator_is_preserved() {
		$markup = $this->block_separator_markup( '&raquo;' );

		$this->assertStringContainsString( '&raquo;', $markup );
	}

	/**
	 * A filter can supply an SVG that is not one of the editor presets.
	 *
	 * The general SVG allowlist keeps its safe drawing and accessibility
	 * attributes instead of applying the strict stored-attribute preset match.
	 *
	 * @return void
	 */
	public function test_filter_supplied_svg_uses_the_general_svg_allowlist() {
		$svg = '<svg xmlns="http://www.w3.org/2000/svg" width="1em" height="1em" viewBox="0 0 16 16" role="img" aria-label="Next"><path fill="none" stroke="currentColor" d="M1 1 L7 7" /></svg>';

		$markup = $this->filter_separator_markup( $svg );

		$this->assertStringContainsString( '<svg', $markup );
		$this->assertStringContainsString( 'role="img"', $markup );
		$this->assertStringContainsString( 'aria-label="Next"', $markup );
		$this->assertStringContainsString( 'stroke="currentColor"', $markup );
		$this->assertStringContainsString( 'd="M1 1 L7 7"', $markup );
		$this->assertStringNotContainsString( $this->escaped( '<svg' ), $markup );
	}

	/**
	 * Dangerous markup is removed even when a developer filter supplies the SVG.
	 *
	 * @return void
	 */
	public function test_filter_supplied_svg_removes_dangerous_markup() {
		$svg = '<svg xmlns="http://www.w3.org/2000/svg" width="1em" height="1em" viewBox="0 0 16 16" onload="alert(1)"><script>alert(1)</script><a href="https://example.com"><path d="M8 8" /></a><path style="fill:red" d="M1 1 L7 7" /></svg>';

		$markup = $this->filter_separator_markup( $svg );

		$this->assertStringContainsString( '<svg', $markup );
		$this->assertStringContainsString( 'd="M1 1 L7 7"', $markup );
		$this->assertStringNotContainsString( '<script', $markup );
		$this->assertStringNotContainsString( 'onload', $markup );
		$this->assertStringNotContainsString( '<a', $markup );
		$this->assertStringNotContainsString( 'href', $markup );
		$this->assertStringNotContainsString( 'style=', $markup );
	}

	/**
	 * A stored separator longer than the limit is ignored.
	 *
	 * The value runs through regexes, so an unbounded attribute would let a
	 * stored icon slow every front-end render down.
	 *
	 * @return void
	 */
	public function test_overlong_svg_separator_attribute_is_ignored() {
		$markup = $this->render_block_markup( $this->separator_of_length( 5000 ) );

		$this->assertStringNotContainsString( '<span class="sep"', $markup );
		$this->assertStringNotContainsString( '<svg', $markup );
	}

	/**
	 * A text separator longer than the limit is ignored as well.
	 *
	 * @return void
	 */
	public function test_overlong_text_separator_attribute_is_ignored() {
		$text   = str_repeat( 'a', 5000 );
		$markup = $this->render_block_markup( $text );

		$this->assertStringNotContainsString( '<span class="sep"', $markup );
		$this->assertStringNotContainsString( $text, $markup );
	}

	/**
	 * The limit applies to a separator supplied by a filter too.
	 *
	 * @return void
	 */
	public function test_overlong_separator_from_a_filter_is_ignored() {
		$markup = $this->filter_trail_markup( $this->separator_of_length( 5000 ) );

		$this->assertStringNotContainsString( '<span class="sep"', $markup );
		$this->assertStringNotContainsString( '<svg', $markup );
	}

	/**
	 * A separator exactly at the limit still renders, so the boundary is
	 * inclusive.
	 *
	 * @return void
	 */
	public function test_separator_at_the_length_limit_still_renders() {
		$separator = $this->separator_of_length( 4096 );

		$this->assertSame( 4096, strlen( $separator ) );

		$markup = $this->render_block_markup( $separator );

		$this->assertStringContainsString( '<span class="sep"', $markup );
		$this->assertStringContainsString( '<svg', $markup );
	}

	/**
	 * A garbage payload that would make the markup scan quadratic is dropped
	 * by the length check before the scan starts.
	 *
	 * @return void
	 */
	public function test_overlong_separator_is_dropped_before_the_markup_scan() {
		$payload = '<svg>' . str_repeat( '<a>', 20000 ) . '<path d="M1 1"/></svg>';

		$this->assertGreaterThan( 4096, strlen( $payload ) );

		$markup = $this->render_block_markup( $payload );

		$this->assertStringNotContainsString( '<span class="sep"', $markup );
		$this->assertStringNotContainsString( '<svg', $markup );
	}

	/**
	 * The separator is decorative: assistive technology must skip it.
	 *
	 * @return void
	 */
	public function test_separator_is_hidden_from_assistive_technology() {
		$markup = $this->render_block_markup( '/' );

		$this->assertStringContainsString( '<span class="sep" aria-hidden="true">/</span>', $markup );
	}
}
