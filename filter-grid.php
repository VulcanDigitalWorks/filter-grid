<?php
/**
 * Plugin Name:       Filter Grid
 * Description:       Lets visitors narrow any post type by its taxonomies, such as treatments by body part or services by trade.
 * Version:           1.0.0
 * Requires at least: 7.0
 * Requires PHP:      8.1
 * Author:            Vulcan Digital Works
 * Author URI:        https://github.com/VulcanDigitalWorks
 * License:           GPL-2.0-or-later
 * Text Domain:       filter-grid
 *
 * @package FilterGrid
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/includes/matching.php';
require_once __DIR__ . '/includes/items.php';
require_once __DIR__ . '/includes/render.php';

add_action( 'init', 'filter_grid_register' );

/**
 * Registers the files, the block and the shortcode.
 */
function filter_grid_register() {
	wp_register_style( 'filter-grid', plugins_url( 'assets/filter-grid.css', __FILE__ ), array(), '1.0.0' );
	wp_register_script_module( 'filter-grid', plugins_url( 'assets/filter-grid.js', __FILE__ ), array(), '1.0.0' );

	// With autoRegister, WordPress 7.0 builds the editor preview and sidebar from this PHP alone.
	register_block_type(
		'vulcan/filter-grid',
		array(
			'api_version'     => 3,
			'title'           => __( 'Filter Grid', 'filter-grid' ),
			'description'     => __( 'A list of posts that visitors can search and filter.', 'filter-grid' ),
			'category'        => 'widgets',
			'icon'            => 'filter',
			'attributes'      => array(
				'postType'   => array(
					'type'    => 'string',
					'label'   => __( 'Post type', 'filter-grid' ),
					'default' => 'post',
				),
				'taxonomies' => array(
					'type'    => 'string',
					'label'   => __( 'Taxonomies, separated by commas', 'filter-grid' ),
					'default' => 'category',
				),
			),
			'supports'        => array(
				'align'        => array( 'wide', 'full' ),
				'html'         => false,
				'autoRegister' => true,
			),
			'style_handles'   => array( 'filter-grid' ),
			'render_callback' => 'filter_grid_block',
		)
	);

	add_shortcode( 'filter_grid', 'filter_grid_shortcode' );
}

/**
 * Renders the block.
 *
 * @param array $attributes Block attributes.
 */
function filter_grid_block( $attributes ) {
	$html = filter_grid_render( $attributes['postType'], $attributes['taxonomies'] );
	return $html ? sprintf( '<div %s>%s</div>', get_block_wrapper_attributes(), $html ) : '';
}

/**
 * Renders [filter_grid post_type="treatment" taxonomies="body-part,care-type"].
 *
 * @param array|string $atts Shortcode attributes.
 */
function filter_grid_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'post_type'  => 'post',
			'taxonomies' => 'category',
		),
		$atts,
		'filter_grid'
	);
	return filter_grid_render( $atts['post_type'], $atts['taxonomies'] );
}
