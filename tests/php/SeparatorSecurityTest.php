<?php
/**
 * Tests for separator output safety.
 *
 * The separator is a block attribute, and the block output is passed to
 * do_shortcode() inside post content. Only the SVG presets the editor offers
 * may render as markup; every other value must be escaped text.
 *
 * @package BreadcrumbBlock\Tests
 */

namespace BreadcrumbBlock\Tests;

use Brain\Monkey;

/**
 * Separator escaping and preset matching.
 */
class SeparatorSecurityTest extends TestCase {

	/**
	 * Render a non-current item so the separator is printed.
	 *
	 * @param string $separator The separator attribute.
	 * @return string
	 */
	private function separator_markup( string $separator ): string {
		$this->stub_query_conditionals( [ 'is_home' ] );
		Monkey\Functions\when( 'home_url' )->justReturn( 'http://example.org/' );
		Monkey\Functions\when( 'single_post_title' )->justReturn( 'Blog' );

		$markup = \Stubbed_Breadcrumbs::get_instance()->get_breadcrumb_trail( [ 'separator' => $separator ] );

		if ( ! preg_match( '#<span class="sep">(.*?)</span>#s', $markup, $matches ) ) {
			return '';
		}

		return $matches[1];
	}

	/**
	 * The SVG values the editor stores, read from the block source.
	 *
	 * @return string[]
	 */
	private function editor_preset_values(): array {
		$source = (string) file_get_contents( dirname( __DIR__, 2 ) . '/src/edit.js' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reading the editor source in a unit test.

		preg_match_all( '/value:\s*`(<svg.*?<\/svg>)`/s', $source, $matches );

		return array_values(
			array_filter(
				$matches[1],
				static fn ( $value ) => str_starts_with( $value, '<svg' )
			)
		);
	}

	/**
	 * Every SVG preset the editor offers must still render as an icon.
	 *
	 * @return void
	 */
	public function test_shipped_svg_presets_render_as_svg() {
		$presets = $this->editor_preset_values();

		$this->assertCount( 3, $presets );

		foreach ( $presets as $preset ) {
			$markup = $this->separator_markup( $preset );

			$this->assertStringContainsString( '<svg', $markup, 'preset: ' . $preset );
			$this->assertStringNotContainsString( '&lt;', $markup, 'preset: ' . $preset );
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

		$markup = $this->separator_markup( $legacy );

		$this->assertStringContainsString( '<svg', $markup );
		$this->assertStringNotContainsString( '&lt;', $markup );
	}

	/**
	 * Free HTML in the separator attribute must not reach the page.
	 *
	 * @return void
	 */
	public function test_markup_separator_is_escaped() {
		$markup = $this->separator_markup( '<script>alert(1)</script>' );

		$this->assertStringNotContainsString( '<script', $markup );
		$this->assertStringContainsString( '&lt;script&gt;', $markup );
	}

	/**
	 * An SVG that is not one of the presets, including an event handler, is text.
	 *
	 * @return void
	 */
	public function test_svg_with_event_handler_is_escaped() {
		$markup = $this->separator_markup( '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"><path d="M0 0"/></svg>' );

		$this->assertStringNotContainsString( '<svg', $markup );
		$this->assertStringContainsString( '&lt;svg', $markup );
	}

	/**
	 * A shortcode in the separator must not survive into the block output.
	 *
	 * @return void
	 */
	public function test_shortcode_separator_is_neutralised() {
		$markup = $this->separator_markup( '[gallery ids=1]' );

		$this->assertStringNotContainsString( '[', $markup );
		$this->assertStringContainsString( '&#91;gallery', $markup );
	}

	/**
	 * A text separator written as an entity keeps rendering as that character.
	 *
	 * @return void
	 */
	public function test_entity_separator_is_preserved() {
		$markup = $this->separator_markup( '&raquo;' );

		$this->assertStringContainsString( '&raquo;', $markup );
	}
}
