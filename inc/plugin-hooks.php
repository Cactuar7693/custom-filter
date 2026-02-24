<?php
defined( 'ABSPATH' ) || exit;

// ─────────────────────────────────────────────
// Enqueue frontend assets
// Select2 loaded from cdnjs for reliability
// ─────────────────────────────────────────────
add_action( 'wp_enqueue_scripts', 'cf_enqueue_frontend_assets' );
function cf_enqueue_frontend_assets() {

	wp_enqueue_style( 'cf-filter-style', CF_URL . 'assets/css/filter.css', [], CF_VERSION );
	wp_enqueue_script( 'cf-filter-script', CF_URL . 'assets/js/filter.js', [ 'jquery' ], CF_VERSION, true );

	$settings = get_option( 'cf_general_settings', [] );
	$filters  = get_option( 'cf_filters', [] );

	$tax_labels = [];
	foreach ( $filters as $f ) {
		if ( ! empty( $f['taxonomy'] ) ) {
			$tax_labels[ 'cf_' . $f['taxonomy'] ] = ! empty( $f['label_text'] )
				? $f['label_text']
				: cf_get_taxonomy_label( $f['taxonomy'] );
		}
	}

	wp_localize_script( 'cf-filter-script', 'CF_Data', [
		'autosubmit' => ! empty( $settings['autosubmit'] ),
		'shop_url'   => function_exists( 'wc_get_page_id' )
			? get_permalink( wc_get_page_id( 'shop' ) )
			: home_url( '/' ),
		'tax_labels' => $tax_labels,
		'i18n'       => [ 'clear_all' => __( 'Clear all', 'cf-plugin' ) ],
	] );
}

// ─────────────────────────────────────────────
// Enqueue admin assets
// ─────────────────────────────────────────────
add_action( 'admin_enqueue_scripts', 'cf_enqueue_admin_assets' );
function cf_enqueue_admin_assets( $hook ) {
	if ( strpos( $hook, 'cf-settings' ) === false ) return;
	wp_enqueue_style( 'cf-admin-style', CF_URL . 'assets/css/admin.css', [], CF_VERSION );
	wp_enqueue_script( 'cf-admin-script', CF_URL . 'assets/js/admin.js',
		[ 'jquery', 'jquery-ui-sortable' ], CF_VERSION, true );
	wp_localize_script( 'cf-admin-script', 'CF_Admin', [
		'ajax_url' => admin_url( 'admin-ajax.php' ),
		'nonce'    => wp_create_nonce( 'cf_admin_nonce' ),
	] );
}

// ─────────────────────────────────────────────
// Shortcodes
// ─────────────────────────────────────────────
require_once CF_PATH . 'inc/filter-render.php';

// Main filter form
add_shortcode( 'custom_filter', 'cf_render_filter_shortcode' );
function cf_render_filter_shortcode( $atts ) {
	$atts = shortcode_atts( [ 'id' => '' ], $atts );
	ob_start();
	cf_render_filter_output();
	return ob_get_clean();
}

// Active filters chips bar — place anywhere via [active_filters]
add_shortcode( 'active_filters', 'cf_render_active_filters_shortcode' );
function cf_render_active_filters_shortcode() {
	$filters  = get_option( 'cf_filters', [] );
	$shop_url = function_exists( 'wc_get_page_id' )
		? get_permalink( wc_get_page_id( 'shop' ) )
		: home_url( '/' );
	ob_start();
	cf_render_active_filters_bar( $filters, $shop_url );
	return ob_get_clean();
}

// ─────────────────────────────────────────────
// Apply cf_* GET params to WC query.
// ─────────────────────────────────────────────
add_action( 'pre_get_posts', 'cf_pre_get_posts_filter' );
function cf_pre_get_posts_filter( $q ) {
	if ( is_admin() || ! $q->is_main_query() ) return;
	if ( ! $q->is_post_type_archive( 'product' ) && ! $q->is_tax() ) return;

	$clauses = cf_build_tax_query_from_request( $_GET );
	if ( empty( $clauses ) ) return;

	$existing = (array) $q->get( 'tax_query' );
	$q->set( 'tax_query', array_merge( $existing, $clauses ) );
}

add_action( 'woocommerce_product_query', 'cf_wc_product_query_filter' );
function cf_wc_product_query_filter( $q ) {
	$clauses = cf_build_tax_query_from_request( $_GET );
	if ( empty( $clauses ) ) return;

	$existing = (array) $q->get( 'tax_query' );
	$q->set( 'tax_query', array_merge( $existing, $clauses ) );
}

// ─────────────────────────────────────────────
// Build tax_query array from cf_* GET params
// ─────────────────────────────────────────────
function cf_build_tax_query_from_request( $params = [] ) {
	$filters   = get_option( 'cf_filters', [] );
	$tax_query = [];

	foreach ( $filters as $filter ) {
		if ( empty( $filter['taxonomy'] ) ) continue;

		$param_key = 'cf_' . $filter['taxonomy'];
		if ( ! isset( $params[ $param_key ] ) || $params[ $param_key ] === '' ) continue;

		$raw   = (array) $params[ $param_key ];
		$slugs = array_values( array_filter( array_map( 'sanitize_text_field', $raw ) ) );
		if ( empty( $slugs ) ) continue;

		$logic    = $filter['logic'] ?? 'or';
		$operator = ( $logic === 'and' ) ? 'AND' : 'IN';

		$tax_query[] = [
			'taxonomy' => $filter['taxonomy'],
			'field'    => 'slug',
			'terms'    => $slugs,
			'operator' => $operator,
		];
	}

	return $tax_query;
}