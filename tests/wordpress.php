<?php
/**
 * Run on a throwaway WordPress site with the plugin active: wp eval-file tests/wordpress.php
 * The sample content it adds is deleted at the end.
 *
 * @package FilterGrid
 */

require __DIR__ . '/sample-content.php';

$failed = 0;
$check  = function ( $name, $pass ) use ( &$failed ) {
	echo ( $pass ? 'ok   ' : 'FAIL ' ) . $name . "\n";
	$failed += $pass ? 0 : 1;
};
$render = function ( $query = array(), $taxonomies = 'body-part,care-type,office' ) {
	$_GET = $query;
	$html = filter_grid_render( 'treatment', $taxonomies );
	$_GET = array();
	return $html;
};
$shown  = fn( $html ) => preg_match( '/role="status"[^>]*>Showing (\d+) of/', $html, $found ) ? (int) $found[1] : null;

$data = json_decode( file_get_contents( __DIR__ . '/cases.json' ), true );
foreach ( $data['cases'] as $case ) {
	$found = array_filter( $data['items'], fn( $item ) => filter_grid_matches( $item, $case['chosen'], $case['search'] ) );
	$check( $case['name'], array_column( $found, 'id' ) === $case['expect'] );
}
foreach ( $data['counts'] as $case ) {
	$check( $case['name'], filter_grid_count( $data['items'], $case['chosen'], $case['search'], $case['group'], $case['slug'] ) === $case['expect'] );
}

$check( 'shows every treatment', 12 === $shown( $render() ) );
$check( 'applies choices from the address', 2 === $shown( $render( array( 'fg_body-part' => array( 'knee' ), 'fg_care-type' => array( 'surgery' ) ) ) ) );
$check( 'hides the rest', 10 === preg_match_all( '/<li [^>]* hidden>/', $render( array( 'fg_body-part' => array( 'knee' ), 'fg_care-type' => array( 'surgery' ) ) ) ) );
$check( 'ignores a term that does not exist', 12 === $shown( $render( array( 'fg_body-part' => array( 'nope', array( 'x' ) ) ) ) ) );
$check( 'survives an array as the search', 12 === $shown( $render( array( 'fg_search' => array( 'x' ) ) ) ) );
$check( 'escapes the search', ! str_contains( $render( array( 'fg_search' => '"><script>alert(1)</script>' ) ), '<script' ) );
$check( 'searches without accents or capitals', 1 === $shown( $render( array( 'fg_search' => 'ACL Répair' ) ) ) );
$check( 'leaves out private taxonomies', ! str_contains( $render( array(), 'body-part,billing-code' ), 'private-code' ) );
$check( 'shows nothing for a private post type', '' === filter_grid_render( 'revision', 'category' ) );
$check( 'the shortcode works', 12 === $shown( do_shortcode( '[filter_grid post_type="treatment" taxonomies="body-part"]' ) ) );
$check( 'the block works', 12 === $shown( do_blocks( '<!-- wp:vulcan/filter-grid {"postType":"treatment","taxonomies":"body-part"} /-->' ) ) );

$draft = wp_insert_post( array( 'post_type' => 'treatment', 'post_status' => 'draft', 'post_title' => 'Hidden draft' ) );
$check( 'leaves out drafts', ! str_contains( $render(), 'Hidden draft' ) );

// Keep the plugin's real output for the demo page.
if ( getenv( 'FILTER_GRID_HTML' ) ) {
	add_filter( 'filter_grid_item', fn( $item ) => array_merge( $item, array( 'url' => '' ) ) );
	file_put_contents( getenv( 'FILTER_GRID_HTML' ), $render() );
}

foreach ( get_posts( array( 'post_type' => 'treatment', 'post_status' => 'any', 'numberposts' => -1 ) ) as $treatment ) {
	wp_delete_post( $treatment->ID, true );
}
foreach ( array( 'body-part', 'care-type', 'office', 'billing-code' ) as $sample_taxonomy ) {
	foreach ( get_terms( array( 'taxonomy' => $sample_taxonomy, 'hide_empty' => false ) ) as $sample_term ) {
		wp_delete_term( $sample_term->term_id, $sample_taxonomy );
	}
}

exit( $failed ? 1 : 0 );
