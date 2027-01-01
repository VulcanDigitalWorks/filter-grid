<?php
/**
 * Decides which items match. assets/matching.js holds the same rules for the browser,
 * and tests/cases.json checks both.
 *
 * @package FilterGrid
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether one item fits the visitor's choices: any choice within a group, and every group.
 *
 * @param array  $item   Item with 'terms' (group => slugs) and 'text' (lower-case search text).
 * @param array  $chosen Group => chosen slugs.
 * @param string $search Lower-case search text.
 */
function filter_grid_matches( $item, $chosen, $search ) {
	foreach ( $chosen as $group => $slugs ) {
		if ( $slugs && ! array_intersect( $slugs, $item['terms'][ $group ] ?? array() ) ) {
			return false;
		}
	}
	foreach ( preg_split( '/\s+/', $search, -1, PREG_SPLIT_NO_EMPTY ) as $word ) {
		if ( ! str_contains( $item['text'], $word ) ) {
			return false;
		}
	}
	return true;
}

/**
 * How many results a choice leads to, given the choices already made in the other groups.
 *
 * @param array  $items  Items.
 * @param array  $chosen Group => chosen slugs.
 * @param string $search Lower-case search text.
 * @param string $group  Group the choice is in.
 * @param string $slug   The choice.
 */
function filter_grid_count( $items, $chosen, $search, $group, $slug ) {
	$chosen[ $group ] = array( $slug );
	return count( array_filter( $items, fn( $item ) => filter_grid_matches( $item, $chosen, $search ) ) );
}
