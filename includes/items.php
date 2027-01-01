<?php
/**
 * Reads the items, the filter groups and the visitor's choices.
 *
 * @package FilterGrid
 */

defined( 'ABSPATH' ) || exit;

/**
 * Lower-case text without accents, so "Rehabilitación" is found by "rehabilitacion".
 *
 * @param string $text Text.
 */
function filter_grid_plain( $text ) {
	return mb_strtolower( remove_accents( trim( $text ) ) );
}

/**
 * The public taxonomies to filter by, with the terms in use.
 *
 * @param string $post_type Post type.
 * @param string $names     Taxonomy names separated by commas.
 * @return array Taxonomy name => array with 'label' and 'terms' (slug => name).
 */
function filter_grid_groups( $post_type, $names ) {
	$groups = array();
	foreach ( wp_parse_list( $names ) as $name ) {
		if ( ! is_taxonomy_viewable( $name ) || ! is_object_in_taxonomy( $post_type, $name ) ) {
			continue;
		}
		$terms = get_terms( array( 'taxonomy' => $name ) );
		if ( $terms && ! is_wp_error( $terms ) ) {
			$groups[ $name ] = array(
				'label' => get_taxonomy( $name )->labels->singular_name,
				'terms' => wp_list_pluck( $terms, 'name', 'slug' ),
			);
		}
	}
	return $groups;
}

/**
 * The published posts, ready to show and to match.
 *
 * @param string $post_type Post type.
 * @param array  $groups    Result of filter_grid_groups().
 */
function filter_grid_items( $post_type, $groups ) {
	$query = new WP_Query(
		array(
			'post_type'           => $post_type,
			'post_status'         => 'publish',
			'has_password'        => false,
			/** Filters how many posts a grid loads. Every one is in the page, so keep this modest. */
			'posts_per_page'      => apply_filters( 'filter_grid_limit', 200, $post_type ),
			'orderby'             => array(
				'menu_order' => 'ASC',
				'title'      => 'ASC',
			),
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		)
	);

	$items = array();
	foreach ( $query->posts as $post ) {
		$item = array(
			'title'   => get_the_title( $post ),
			'url'     => get_permalink( $post ),
			'excerpt' => wp_strip_all_tags( get_the_excerpt( $post ) ),
			'terms'   => array(),
			'labels'  => array(),
		);
		foreach ( array_keys( $groups ) as $taxonomy ) {
			$terms                      = get_the_terms( $post, $taxonomy );
			$terms                      = is_array( $terms ) ? $terms : array();
			$item['terms'][ $taxonomy ] = wp_list_pluck( $terms, 'slug' );
			$item['labels']             = array_merge( $item['labels'], wp_list_pluck( $terms, 'name' ) );
		}

		/** Filters one item. Set 'url' to an empty string to leave out the link. */
		$item = apply_filters( 'filter_grid_item', $item, $post );

		$text         = implode( ' ', array( $item['title'], $item['excerpt'], ...$item['labels'] ) );
		$item['text'] = filter_grid_plain( html_entity_decode( $text, ENT_QUOTES, 'UTF-8' ) );
		$items[]      = $item;
	}
	return $items;
}

/**
 * The choices in the page address. Anything that is not a real term is dropped.
 *
 * @param array $groups Result of filter_grid_groups().
 * @return array Group => chosen slugs.
 */
function filter_grid_chosen( $groups ) {
	$chosen = array();
	foreach ( $groups as $name => $group ) {
		// Reading a public filter changes nothing, so there is no nonce to check.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$sent            = isset( $_GET[ "fg_$name" ] ) ? (array) wp_unslash( $_GET[ "fg_$name" ] ) : array();
		$slugs           = array_map( 'strval', array_keys( $group['terms'] ) );
		$chosen[ $name ] = array_values( array_intersect( $slugs, array_filter( $sent, 'is_string' ) ) );
	}
	return $chosen;
}

/**
 * The search text in the page address.
 */
function filter_grid_search() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$search = $_GET['fg_search'] ?? '';
	return is_string( $search ) ? sanitize_text_field( wp_unslash( $search ) ) : '';
}
