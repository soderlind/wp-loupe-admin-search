<?php
declare(strict_types=1);

namespace Soderlind\Plugin\WPLoupeAdmin\Tests;

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use Soderlind\Plugin\WPLoupeAdmin\WP_Loupe_Admin_Indexer;
use Soderlind\Plugin\WPLoupeAdmin\WP_Loupe_Admin_Query_Integration;

final class AdminQueryIntegrationTest extends TestCase {
	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		Functions\when( 'is_admin' )->justReturn( true );
		$GLOBALS[ 'pagenow' ] = 'edit.php';
		unset( $_GET[ 'orderby' ] );
	}

	protected function tearDown(): void {
		unset( $_GET[ 'orderby' ] );
		Monkey\tearDown();
		parent::tearDown();
	}

	/**
	 * @param array<int,array<string,mixed>> $hits
	 */
	private function integration( array $hits ): WP_Loupe_Admin_Query_Integration {
		$indexer = $this->createMock( WP_Loupe_Admin_Indexer::class);
		$indexer->method( 'search' )->willReturn( $hits );

		return new WP_Loupe_Admin_Query_Integration( [ 'post', 'page' ], $indexer );
	}

	public function test_registers_late_pre_get_posts_hook(): void {
		$integration = $this->integration( [] );

		Functions\expect( 'add_action' )
			->once()
			->with( 'pre_get_posts', [ $integration, 'maybe_restrict_to_loupe_hits' ], 1000 );

		$integration->register();
		self::addToAssertionCount( 1 );
	}

	public function test_restricts_native_query_to_hits_in_relevance_order(): void {
		$query = new \WP_Query( [ 's' => 'hello', 'post_type' => 'post', 'post_status' => 'draft', 'author' => 3 ] );

		$this->integration( [
			[ 'id' => 11, 'post_type' => 'post' ],
			[ 'id' => 10, 'post_type' => 'post' ],
			[ 'id' => 12, 'post_type' => 'page' ],
		] )->maybe_restrict_to_loupe_hits( $query );

		self::assertSame( [ 11, 10 ], $query->get( 'post__in' ) );
		self::assertSame( '', $query->get( 's' ) );
		self::assertSame( 'post__in', $query->get( 'orderby' ) );
		// List table filters are left for WP_Query to apply.
		self::assertSame( 'draft', $query->get( 'post_status' ) );
		self::assertSame( 3, $query->get( 'author' ) );
	}

	public function test_no_hits_matches_nothing(): void {
		$query = new \WP_Query( [ 's' => 'nothing', 'post_type' => 'post' ] );

		$this->integration( [] )->maybe_restrict_to_loupe_hits( $query );

		self::assertSame( [ 0 ], $query->get( 'post__in' ) );
	}

	public function test_intersects_existing_post__in(): void {
		$query = new \WP_Query( [ 's' => 'hello', 'post_type' => 'post', 'post__in' => [ 10, 99 ] ] );

		$this->integration( [
			[ 'id' => 11, 'post_type' => 'post' ],
			[ 'id' => 10, 'post_type' => 'post' ],
		] )->maybe_restrict_to_loupe_hits( $query );

		self::assertSame( [ 10 ], $query->get( 'post__in' ) );
	}

	public function test_keeps_column_sort_chosen_by_user(): void {
		$_GET[ 'orderby' ] = 'title';
		$query             = new \WP_Query( [ 's' => 'hello', 'post_type' => 'post', 'orderby' => 'title', 'order' => 'asc' ] );

		$this->integration( [ [ 'id' => 10, 'post_type' => 'post' ] ] )->maybe_restrict_to_loupe_hits( $query );

		self::assertSame( 'title', $query->get( 'orderby' ) );
		self::assertSame( 'asc', $query->get( 'order' ) );
	}

	public function test_leaves_trash_and_other_screens_alone(): void {
		$trash = new \WP_Query( [ 's' => 'hello', 'post_type' => 'post', 'post_status' => 'trash' ] );
		$this->integration( [ [ 'id' => 10, 'post_type' => 'post' ] ] )->maybe_restrict_to_loupe_hits( $trash );
		self::assertSame( 'hello', $trash->get( 's' ) );
		self::assertNull( $trash->get( 'post__in' ) );

		$GLOBALS[ 'pagenow' ] = 'index.php';
		$other                = new \WP_Query( [ 's' => 'hello', 'post_type' => 'post' ] );
		$this->integration( [ [ 'id' => 10, 'post_type' => 'post' ] ] )->maybe_restrict_to_loupe_hits( $other );
		self::assertSame( 'hello', $other->get( 's' ) );
	}
}
