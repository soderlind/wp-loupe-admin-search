<?php
namespace Soderlind\Plugin\WPLoupeAdmin;

/**
 * Server-side integration for native admin post search tables.
 */
class WP_Loupe_Admin_Query_Integration {
	/** @var array<int,string> */
	private $post_types = [];

	/** @var WP_Loupe_Admin_Indexer */
	private $indexer;

	/**
	 * @param array<int,string>      $post_types Indexed post types.
	 * @param WP_Loupe_Admin_Indexer $indexer    Admin indexer instance.
	 */
	public function __construct( array $post_types, WP_Loupe_Admin_Indexer $indexer ) {
		$this->post_types = $post_types;
		$this->indexer    = $indexer;
	}

	/**
	 * Register native admin query hooks.
	 *
	 * Runs late so post__in set by other plugins (or the sticky view) is respected.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'pre_get_posts', [ $this, 'maybe_restrict_to_loupe_hits' ], 1000 );
	}

	/**
	 * Replace the SQL LIKE search of supported admin list tables with Loupe Search hits.
	 *
	 * The query is restricted to the matching IDs and the search term is cleared,
	 * so WordPress still applies the list table's status, author, taxonomy and
	 * date filters, the read permission checks for private posts and pagination.
	 * Results are ordered by relevance unless the user sorted by a column.
	 *
	 * @param \WP_Query $query Query instance.
	 * @return void
	 */
	public function maybe_restrict_to_loupe_hits( \WP_Query $query ): void {
		if ( ! $this->should_intercept_posts_query( $query ) ) {
			return;
		}

		$query_string = trim( (string) $query->get( 's' ) );
		if ( '' === $query_string ) {
			return;
		}

		$post_types = $this->get_query_post_types( $query );
		if ( empty( $post_types ) ) {
			return;
		}

		$ids = [];
		foreach ( $this->indexer->search( $query_string, $post_types ) as $hit ) {
			if ( is_array( $hit ) && ! empty( $hit[ 'id' ] ) && in_array( (string) ( $hit[ 'post_type' ] ?? '' ), $post_types, true ) ) {
				$ids[] = (int) $hit[ 'id' ];
			}
		}
		$ids = array_values( array_unique( $ids ) );

		$existing = array_filter( array_map( 'intval', (array) $query->get( 'post__in' ) ) );
		if ( ! empty( $existing ) ) {
			$ids = array_values( array_intersect( $ids, $existing ) );
		}

		$query->set( 'post__in', empty( $ids ) ? [ 0 ] : $ids );
		$query->set( 's', '' );

		if ( ! $this->has_requested_orderby() ) {
			$query->set( 'orderby', 'post__in' );
			$query->set( 'order', '' );
		}
	}

	/**
	 * Whether the user explicitly sorted the list table by a column.
	 *
	 * @return bool
	 */
	private function has_requested_orderby(): bool {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only list table sort parameter.
		return isset( $_GET[ 'orderby' ] ) && '' !== $_GET[ 'orderby' ];
	}

	/**
	 * Determine whether the query is a supported admin search.
	 *
	 * @param \WP_Query $query Query instance.
	 * @return bool
	 */
	private function should_intercept_posts_query( \WP_Query $query ): bool {
		global $pagenow;

		if ( ! is_admin() || ! $query->is_main_query() || ! $query->is_search() ) {
			return false;
		}

		if ( ! in_array( $pagenow, [ 'edit.php', 'upload.php' ], true ) ) {
			return false;
		}

		if ( 'attachment' === $query->get( 'post_type' ) ) {
			return false;
		}

		$status = $query->get( 'post_status' );
		if ( $status && 'any' !== $status && ! in_array( $status, [ 'publish', 'draft', 'pending', 'private', 'future' ], true ) ) {
			return false;
		}

		return true;
	}

	/**
	 * Resolve indexed post types relevant to the query.
	 *
	 * @param \WP_Query $query Query instance.
	 * @return array<int,string>
	 */
	private function get_query_post_types( \WP_Query $query ): array {
		$post_type = $query->get( 'post_type' );

		if ( empty( $post_type ) ) {
			$post_type = 'post';
		}

		$post_types = is_array( $post_type ) ? array_map( 'strval', $post_type ) : [ (string) $post_type ];

		return array_values( array_intersect( $this->post_types, $post_types ) );
	}
}
