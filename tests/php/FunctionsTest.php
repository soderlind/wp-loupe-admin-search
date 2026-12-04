<?php
declare(strict_types=1);

namespace Soderlind\Plugin\WPLoupeAdmin\Tests;

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;

use function Soderlind\Plugin\WPLoupeAdmin\indexed_post_types;
use function Soderlind\Plugin\WPLoupeAdmin\loupe_option;

final class FunctionsTest extends TestCase {
	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		Functions\when( 'apply_filters' )->returnArg( 2 );
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	/**
	 * @param array<string,mixed> $options
	 */
	private function stub_options( array $options ): void {
		Functions\when( 'get_option' )->alias(
			static fn( string $name, $default = false ) => array_key_exists( $name, $options ) ? $options[ $name ] : $default
		);
	}

	public function test_loupe_option_prefers_loupe_search_prefix(): void {
		$this->stub_options( [
			'loupe_search_advanced' => [ 'typo_enabled' => false ],
			'wp_loupe_advanced'     => [ 'typo_enabled' => true ],
		] );

		self::assertSame( [ 'typo_enabled' => false ], loupe_option( 'advanced' ) );
	}

	public function test_loupe_option_falls_back_to_legacy_prefix_then_default(): void {
		$this->stub_options( [ 'wp_loupe_advanced' => [ 'typo_enabled' => true ] ] );
		self::assertSame( [ 'typo_enabled' => true ], loupe_option( 'advanced' ) );

		$this->stub_options( [] );
		self::assertSame( [], loupe_option( 'advanced' ) );
	}

	public function test_indexed_post_types_reads_current_option(): void {
		$this->stub_options( [
			'loupe_search_custom_post_types' => [ 'loupe_search_post_type_field' => [ 'post', 'hlz_movie' ] ],
		] );

		self::assertSame( [ 'post', 'hlz_movie' ], indexed_post_types() );
	}

	public function test_indexed_post_types_reads_legacy_option(): void {
		$this->stub_options( [
			'wp_loupe_custom_post_types' => [ 'wp_loupe_post_type_field' => [ 'page' ] ],
		] );

		self::assertSame( [ 'page' ], indexed_post_types() );
	}

	public function test_indexed_post_types_defaults_to_post_and_page(): void {
		$this->stub_options( [] );

		self::assertSame( [ 'post', 'page' ], indexed_post_types() );
	}
}
