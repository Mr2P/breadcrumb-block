<?php
/**
 * Tests for the attachment trail.
 *
 * @package BreadcrumbBlock\Tests
 */

namespace BreadcrumbBlock\Tests;

use BreadcrumbBlock\Breadcrumbs;
use Brain\Monkey;

/**
 * Attachment trails, including attachments whose parent post is gone.
 */
class AttachmentTrailTest extends TestCase {

	/**
	 * The attachment ID used in the tests.
	 *
	 * @var int
	 */
	const ATTACHMENT_ID = 1611;

	/**
	 * The parent post ID used in the tests.
	 *
	 * @var int
	 */
	const PARENT_ID = 1610;

	/**
	 * An attachment with an existing parent post shows the parent in the trail.
	 *
	 * @return void
	 */
	public function test_attachment_trail_includes_the_parent_post() {
		$items = $this->attachment_trail( self::PARENT_ID, true );

		$this->assertCount( 3, $items );
		$this->assertSame( 'Home', $items[0][0] );
		$this->assertSame( 'Parent Title', $items[1][0] );
		$this->assertSame( 'http://example.org/parent/', $items[1][1] );
		$this->assertSame( 'Attachment Title', $items[2][0] );
		$this->assertSame( 'http://example.org/attachment/', $items[2][1] );
		$this->assertSame( [ 'aria-current' => 'page' ], $items[2][2] );
	}

	/**
	 * An attachment whose parent post no longer exists must not fatal: the
	 * parent is skipped and the attachment itself is the only crumb.
	 *
	 * @return void
	 */
	public function test_attachment_trail_skips_a_missing_parent_post() {
		$items = $this->attachment_trail( self::PARENT_ID, false );

		$this->assertCount( 2, $items );
		$this->assertSame( 'Home', $items[0][0] );
		$this->assertSame( 'Attachment Title', $items[1][0] );
		$this->assertSame( 'http://example.org/attachment/', $items[1][1] );
		$this->assertSame( [ 'aria-current' => 'page' ], $items[1][2] );
	}

	/**
	 * An unattached attachment (no parent) shows the attachment only once.
	 *
	 * @return void
	 */
	public function test_attachment_trail_for_an_unattached_attachment() {
		$items = $this->attachment_trail( 0, false );

		$this->assertCount( 2, $items );
		$this->assertSame( 'Home', $items[0][0] );
		$this->assertSame( 'Attachment Title', $items[1][0] );
		$this->assertSame( 'http://example.org/attachment/', $items[1][1] );
	}

	/**
	 * Build the trail of an attachment page.
	 *
	 * @param int  $parent_id     The parent post ID of the attachment.
	 * @param bool $parent_exists Whether the parent post still exists.
	 * @return array The trail items.
	 */
	private function attachment_trail( int $parent_id, bool $parent_exists ): array {
		$attachment = new \WP_Post( self::ATTACHMENT_ID, 'attachment', $parent_id, 'Attachment Title' );
		$parent     = $parent_exists ? new \WP_Post( self::PARENT_ID, 'post', 0, 'Parent Title' ) : null;

		$posts      = [ self::ATTACHMENT_ID => $attachment ];
		$permalinks = [ self::ATTACHMENT_ID => 'http://example.org/attachment/' ];

		if ( $parent ) {
			$posts[ self::PARENT_ID ]      = $parent;
			$permalinks[ self::PARENT_ID ] = 'http://example.org/parent/';
		}

		$GLOBALS['post'] = $attachment; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Simulating the WordPress global for the attachment trail.

		$this->stub_query_conditionals( [ 'is_attachment' ] );
		$this->stub_post_lookups( $posts, $permalinks, $attachment );

		Monkey\Functions\when( 'home_url' )->justReturn( 'http://example.org/' );
		Monkey\Functions\when( 'get_option' )->justReturn( '' );
		Monkey\Functions\when( 'get_post_meta' )->justReturn( '' );
		Monkey\Functions\when( 'get_the_category' )->justReturn( [] );
		Monkey\Functions\when( 'get_post_type_object' )->alias(
			static fn () => new \WP_Post_Type( 'attachment' )
		);

		$breadcrumbs = Breadcrumbs::get_instance();
		$breadcrumbs->parse_args( [] );

		return $breadcrumbs->generate();
	}
}
