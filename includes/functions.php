<?php
/**
 * Helpers for reading Loupe Search settings.
 *
 * @package Soderlind\Plugin\WPLoupeAdmin
 */

declare(strict_types=1);

namespace Soderlind\Plugin\WPLoupeAdmin;

/**
 * Read a Loupe Search option.
 *
 * Loupe Search 1.2.4 moved its options from `wp_loupe_*` to `loupe_search_*`
 * and deleted the old rows; the old name is read only when the new one is missing.
 *
 * @param string $name    Option name without prefix, e.g. 'advanced'.
 * @param mixed  $default Value when neither option exists.
 * @return mixed
 */
function loupe_option( string $name, $default = [] ) {
	$value = get_option( 'loupe_search_' . $name, null );
	if ( null === $value || false === $value ) {
		$value = get_option( 'wp_loupe_' . $name, $default );
	}
	return $value;
}

/**
 * Post types indexed by Loupe Search.
 *
 * @return array<int,string>
 */
function indexed_post_types(): array {
	if ( class_exists( '\\Soderlind\\Plugin\\LoupeSearch\\WP_Loupe_Utils' ) ) {
		return \Soderlind\Plugin\LoupeSearch\WP_Loupe_Utils::get_indexed_post_types();
	}

	$options    = (array) loupe_option( 'custom_post_types' );
	$post_types = $options[ 'loupe_search_post_type_field' ] ?? $options[ 'wp_loupe_post_type_field' ] ?? [];
	$post_types = empty( $post_types ) ? [ 'post', 'page' ] : (array) $post_types;

	/** This filter is documented in Loupe Search's class-wp-loupe-utils.php */
	return array_values( (array) apply_filters( 'loupe_search_post_types', $post_types ) );
}
