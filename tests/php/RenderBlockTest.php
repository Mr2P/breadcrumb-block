<?php
/**
 * Tests for the block render callback attributes.
 *
 * @package BreadcrumbBlock\Tests
 */

namespace BreadcrumbBlock\Tests;

use Brain\Monkey;

/**
 * The gap and separator attributes as they reach the markup.
 */
class RenderBlockTest extends TestCase {

	/**
	 * Render the block and return the wrapper attributes it built.
	 *
	 * @param array $attributes Block attributes.
	 * @return array
	 */
	private function wrapper_attributes( array $attributes ): array {
		$captured = [];
		$this->stub_query_conditionals( [ 'is_front_page' ] );
		Monkey\Functions\when( 'home_url' )->justReturn( 'http://example.org/' );
		Monkey\Functions\when( 'get_block_wrapper_attributes' )->alias(
			static function ( $extra = [] ) use ( &$captured ) {
				$captured = $extra;

				return '';
			}
		);

		\BreadcrumbBlock\breadcrumb_block_render_block(
			$attributes + [
				'separator' => '/',
				'labels'    => [],
			],
			'',
			new \WP_Block()
		);

		return $captured;
	}

	/**
	 * A gap attribute is only printed when it is a CSS length.
	 *
	 * @return void
	 */
	public function test_gap_attribute_rejects_anything_but_a_css_length() {
		$rejected = [
			'1em;position:fixed;inset:0;background:red',
			'expression(alert(1))',
			'1em}body{display:none',
			'1em;',
			'',
			'red',
			'10',
			'1e3px',
			'-1em',
			'calc(1px + 1px)',
			'1em ',
		];

		foreach ( $rejected as $gap ) {
			$this->assertSame( '', \BreadcrumbBlock\breadcrumb_block_sanitize_gap( $gap ), 'gap: ' . $gap );
			$this->assertSame( '', $this->wrapper_attributes( [ 'gap' => $gap ] )['style'], 'style for gap: ' . $gap );
		}

		// A unitless zero is a valid CSS length.
		$this->assertSame( '0', \BreadcrumbBlock\breadcrumb_block_sanitize_gap( '0' ) );
		$this->assertSame( '--bb--crumb-gap:0;', $this->wrapper_attributes( [ 'gap' => '0' ] )['style'] );

		$this->assertSame( '1em', \BreadcrumbBlock\breadcrumb_block_sanitize_gap( '1em' ) );
		$this->assertSame( '.4em', \BreadcrumbBlock\breadcrumb_block_sanitize_gap( '.4em' ) );
		$this->assertSame( '12.5px', \BreadcrumbBlock\breadcrumb_block_sanitize_gap( '12.5px' ) );
		$this->assertSame( '100%', \BreadcrumbBlock\breadcrumb_block_sanitize_gap( '100%' ) );
		$this->assertSame( '', \BreadcrumbBlock\breadcrumb_block_sanitize_gap( [ '1em' ] ) );
		$this->assertSame( '', \BreadcrumbBlock\breadcrumb_block_sanitize_gap( null ) );

		$this->assertSame( '--bb--crumb-gap:.4em;', $this->wrapper_attributes( [ 'gap' => '.4em' ] )['style'] );
	}

	/**
	 * A non-string separator attribute never reaches the trail arguments.
	 *
	 * @return void
	 */
	public function test_separator_attribute_must_be_a_string() {
		$trail_args = [];
		$this->override_apply_filters(
			static function ( $hook_name, $value ) use ( &$trail_args ) {
				if ( 'breadcrumb_block_get_args' === $hook_name ) {
					$trail_args = $value;
				}

				return $value;
			}
		);

		$this->wrapper_attributes(
			[
				'separator' => [ '<img src=x onerror=alert(1)>' ],
			]
		);

		$this->assertSame( '', $trail_args['separator'] );
	}
}
