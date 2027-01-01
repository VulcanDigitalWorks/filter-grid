<?php
/**
 * Prints the filters and the items.
 *
 * @package FilterGrid
 */

defined( 'ABSPATH' ) || exit;

/**
 * Builds the whole grid. Choices in the address are applied here, so the filters work without JavaScript.
 *
 * @param string $post_type  Post type.
 * @param string $taxonomies Taxonomy names separated by commas.
 */
function filter_grid_render( $post_type, $taxonomies ) {
	if ( ! is_post_type_viewable( $post_type ) ) {
		return '';
	}
	$groups = filter_grid_groups( $post_type, $taxonomies );
	$items  = filter_grid_items( $post_type, $groups );
	if ( ! $items ) {
		return '';
	}

	wp_enqueue_style( 'filter-grid' );
	wp_enqueue_script_module( 'filter-grid' );

	$id      = wp_unique_id( 'filter-grid-' );
	$type    = get_post_type_object( $post_type )->labels;
	$chosen  = filter_grid_chosen( $groups );
	$search  = filter_grid_search();
	$plain   = filter_grid_plain( $search );
	$visible = count( array_filter( $items, fn( $item ) => filter_grid_matches( $item, $chosen, $plain ) ) );
	$reset   = remove_query_arg( array_merge( array( 'fg_search' ), array_map( fn( $name ) => "fg_$name", array_keys( $groups ) ) ) );
	/* translators: %s: plural name of the post type, such as Treatments. */
	$about = sprintf( __( 'Search and filter the list of %s on this page.', 'filter-grid' ), $type->name );
	/* translators: 1: number of items showing, 2: number of items in all. */
	$status = __( 'Showing %1$d of %2$d', 'filter-grid' );

	ob_start();
	?>
<filter-grid class="filter-grid">
	<form class="filter-grid__form" method="get" toolname="<?php echo esc_attr( 'filter_' . str_replace( '-', '_', $post_type ) ); ?>" tooldescription="<?php echo esc_attr( $about ); ?>" toolautosubmit>
		<?php if ( ! get_option( 'permalink_structure' ) && get_queried_object_id() ) : ?>
		<input type="hidden" name="<?php echo is_page() ? 'page_id' : 'p'; ?>" value="<?php echo (int) get_queried_object_id(); ?>">
		<?php endif; ?>
		<div class="filter-grid__search">
			<label for="<?php echo esc_attr( "$id-search" ); ?>"><?php echo esc_html( $type->search_items ); ?></label>
			<input type="search" id="<?php echo esc_attr( "$id-search" ); ?>" name="fg_search" value="<?php echo esc_attr( $search ); ?>" autocomplete="off">
		</div>
		<?php if ( $groups ) : ?>
		<details class="filter-grid__filters">
			<summary><?php esc_html_e( 'Filters', 'filter-grid' ); ?></summary>
			<?php foreach ( $groups as $name => $group ) : ?>
			<fieldset>
				<legend><?php echo esc_html( $group['label'] ); ?></legend>
				<?php foreach ( $group['terms'] as $slug => $label ) : ?>
				<label>
					<input type="checkbox" name="<?php echo esc_attr( "fg_{$name}[]" ); ?>" value="<?php echo esc_attr( $slug ); ?>" <?php checked( in_array( (string) $slug, $chosen[ $name ], true ) ); ?>>
					<span><?php echo esc_html( $label ); ?></span>
					<span class="filter-grid__count"><?php echo (int) filter_grid_count( $items, $chosen, $plain, $name, (string) $slug ); ?></span>
				</label>
				<?php endforeach; ?>
			</fieldset>
			<?php endforeach; ?>
		</details>
		<?php endif; ?>
		<button class="filter-grid__submit"><?php esc_html_e( 'Show results', 'filter-grid' ); ?></button>
	</form>
	<div class="filter-grid__results">
		<div class="filter-grid__bar">
			<p role="status" data-text="<?php echo esc_attr( $status ); ?>"><?php echo esc_html( sprintf( $status, $visible, count( $items ) ) ); ?></p>
			<a href="<?php echo esc_url( $reset ); ?>" data-reset <?php echo array_filter( $chosen ) || $search ? '' : 'hidden'; ?>><?php esc_html_e( 'Clear all', 'filter-grid' ); ?></a>
		</div>
		<p class="filter-grid__empty" <?php echo $visible ? 'hidden' : ''; ?>><?php esc_html_e( 'Nothing matches all of those choices. Try removing one.', 'filter-grid' ); ?></p>
		<ul class="filter-grid__items" role="list">
			<?php foreach ( $items as $item ) : ?>
			<li data-terms="<?php echo esc_attr( wp_json_encode( $item['terms'] ) ); ?>" data-search="<?php echo esc_attr( $item['text'] ); ?>" <?php echo filter_grid_matches( $item, $chosen, $plain ) ? '' : 'hidden'; ?>>
				<h3><?php echo $item['url'] ? sprintf( '<a href="%s">%s</a>', esc_url( $item['url'] ), wp_kses_post( $item['title'] ) ) : wp_kses_post( $item['title'] ); ?></h3>
				<p><?php echo esc_html( $item['excerpt'] ); ?></p>
				<?php if ( $item['labels'] ) : ?>
				<p class="filter-grid__terms"><?php echo esc_html( implode( ', ', $item['labels'] ) ); ?></p>
				<?php endif; ?>
			</li>
			<?php endforeach; ?>
		</ul>
	</div>
</filter-grid>
	<?php
	// Blank lines would become empty paragraphs when a shortcode runs through wpautop.
	return trim( preg_replace( '/\n\s*\n/', "\n", ob_get_clean() ) );
}
