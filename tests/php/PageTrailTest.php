<?php
/**
 * Tests for the page trail.
 *
 * @package BreadcrumbBlock\Tests
 */

namespace BreadcrumbBlock\Tests;

use BreadcrumbBlock\Breadcrumbs;
use Brain\Monkey;

/**
 * Page trails, including pages whose parent page is gone.
 */
class PageTrailTest extends TestCase {

	/**
	 * The page ID used in the tests.
	 *
	 * @var int
	 */
	const PAGE_ID = 1700;

	/**
	 * The parent page ID used in the tests.
	 *
	 * @var int
	 */
	const PARENT_ID = 1610;

	/**
	 * A page with an existing parent shows the parent page in the trail.
	 *
	 * @return void
	 */
	public function test_page_trail_includes_the_parent_page() {
		$items = $this->page_trail( self::PARENT_ID, true );

		$this->assertCount( 3, $items );
		$this->assertSame( 'Home', $items[0][0] );
		$this->assertSame( 'Parent Title', $items[1][0] );
		$this->assertSame( 'http://example.org/parent/', $items[1][1] );
		$this->assertSame( 'Page Title', $items[2][0] );
		$this->assertSame( 'http://example.org/page/', $items[2][1] );
		$this->assertSame( [ 'aria-current' => 'page' ], $items[2][2] );
	}

	/**
	 * A page whose parent page no longer exists must not warn: the parent chain
	 * stops at the missing page and the page itself is the only crumb.
	 *
	 * @return void
	 */
	public function test_page_trail_skips_a_missing_parent_page() {
		$items = $this->page_trail( self::PARENT_ID, false );

		$this->assertCount( 2, $items );
		$this->assertSame( 'Home', $items[0][0] );
		$this->assertSame( 'Page Title', $items[1][0] );
		$this->assertSame( 'http://example.org/page/', $items[1][1] );
		$this->assertSame( [ 'aria-current' => 'page' ], $items[1][2] );
	}

	/**
	 * Build the trail of a page.
	 *
	 * @param int  $parent_id     The parent page ID of the page.
	 * @param bool $parent_exists Whether the parent page still exists.
	 * @return array The trail items.
	 */
	private function page_trail( int $parent_id, bool $parent_exists ): array {
		$page   = new \WP_Post( self::PAGE_ID, 'page', $parent_id, 'Page Title' );
		$parent = $parent_exists ? new \WP_Post( self::PARENT_ID, 'page', 0, 'Parent Title' ) : null;

		$posts      = [ self::PAGE_ID => $page ];
		$permalinks = [ self::PAGE_ID => 'http://example.org/page/' ];

		if ( $parent ) {
			$posts[ self::PARENT_ID ]      = $parent;
			$permalinks[ self::PARENT_ID ] = 'http://example.org/parent/';
		}

		$GLOBALS['post'] = $page; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Simulating the WordPress global for the page trail.

		$this->stub_query_conditionals( [ 'is_page' ] );
		$this->stub_post_lookups( $posts, $permalinks, $page );

		Monkey\Functions\when( 'home_url' )->justReturn( 'http://example.org/' );
		Monkey\Functions\when( 'get_option' )->justReturn( '' );
		Monkey\Functions\when( 'get_post_meta' )->justReturn( '' );

		$breadcrumbs = Breadcrumbs::get_instance();
		$breadcrumbs->parse_args( [] );

		return $breadcrumbs->generate();
	}
}
