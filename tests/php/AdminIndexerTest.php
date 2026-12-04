<?php
declare(strict_types=1);

namespace Soderlind\Plugin\WPLoupeAdmin\Tests;

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use Soderlind\Plugin\WPLoupeAdmin\WP_Loupe_Admin_Indexer;

final class AdminIndexerTest extends TestCase {
	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	public function test_sanitized_taxonomy_field_reads_terms_from_the_real_slug(): void {
		Functions\when( 'is_wp_error' )->justReturn( false );
		Functions\expect( 'wp_get_post_terms' )
			->once()
			->with( 7, 'topic-tag', [ 'fields' => 'names' ] )
			->andReturn( [ 'support' ] );

		$indexer = ( new \ReflectionClass( WP_Loupe_Admin_Indexer::class ) )->newInstanceWithoutConstructor();
		$resolve = new \ReflectionMethod( $indexer, 'resolve_field_value' );
		$post     = new \WP_Post();
		$post->ID = 7;

		self::assertSame(
			[ 'support' ],
			$resolve->invoke( $indexer, $post, 'taxonomy_topic_tag', [ 'taxonomy' => 'topic-tag' ] )
		);
	}
}
