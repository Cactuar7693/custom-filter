<?php
defined( 'ABSPATH' ) || exit;

// Save taxonomies list
add_action( 'admin_post_cf_save_taxonomies', 'cf_save_taxonomies' );
function cf_save_taxonomies() {
	check_admin_referer( 'cf_save_taxonomies' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Unauthorized' );
	}

	$filters = [];

	if ( ! empty( $_POST['cf_filters'] ) && is_array( $_POST['cf_filters'] ) ) {
		foreach ( $_POST['cf_filters'] as $filter ) {
			$filters[] = [
				'taxonomy'       => sanitize_key( $filter['taxonomy'] ?? '' ),
				'label_type'     => sanitize_key( $filter['label_type'] ?? 'selector' ),
				'label_text'     => sanitize_text_field( $filter['label_text'] ?? '' ),
				'dropdown_open'  => ! empty( $filter['dropdown_open'] ),
				'list_style'     => sanitize_key( $filter['list_style'] ?? 'checkbox' ),
				'logic'          => sanitize_key( $filter['logic'] ?? 'or' ),
			];
		}
	}

	update_option( 'cf_filters', $filters );
	wp_redirect( admin_url( 'admin.php?page=cf-settings&tab=taxonomies&saved=1' ) );
	exit;
}

function cf_render_tab_taxonomies() {
	$filters    = get_option( 'cf_filters', [] );
	$taxonomies = cf_get_available_taxonomies();
	?>

	<?php if ( isset( $_GET['saved'] ) ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Filters saved.', 'cf-plugin' ); ?></p></div>
	<?php endif; ?>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="cf-taxonomies-form">
		<?php wp_nonce_field( 'cf_save_taxonomies' ); ?>
		<input type="hidden" name="action" value="cf_save_taxonomies">

		<div id="cf-filters-list">
			<?php foreach ( $filters as $i => $filter ) : ?>
				<?php cf_render_filter_row( $i, $filter, $taxonomies ); ?>
			<?php endforeach; ?>
		</div>

		<button type="button" id="cf-add-filter" class="button button-secondary">
			&#43; <?php esc_html_e( 'Add Filter', 'cf-plugin' ); ?>
		</button>

		<p class="submit">
			<button type="submit" class="button button-primary">
				<?php esc_html_e( 'Save Filters', 'cf-plugin' ); ?>
			</button>
		</p>
	</form>


	<template id="cf-filter-row-template">
		<?php cf_render_filter_row( '__INDEX__', [], $taxonomies ); ?>
	</template>

	<?php
}

function cf_render_filter_row( $index, $data, $taxonomies ) {
	$taxonomy      = $data['taxonomy']      ?? '';
	$label_type    = $data['label_type']    ?? 'selector';
	$label_text    = $data['label_text']    ?? '';
	$dropdown_open = $data['dropdown_open'] ?? false;
	$list_style    = $data['list_style']    ?? 'checkbox';
	$logic         = $data['logic']         ?? 'or';

	$name = "cf_filters[$index]";
	?>
	<div class="cf-filter-row" data-index="<?php echo esc_attr( $index ); ?>">
		<div class="cf-filter-row__header">
			<span class="cf-filter-row__drag dashicons dashicons-menu"></span>
			<strong class="cf-filter-row__title">
				<?php echo $taxonomy ? esc_html( cf_get_taxonomy_label( $taxonomy ) ) : esc_html__( 'New Filter', 'cf-plugin' ); ?>
			</strong>
			<button type="button" class="cf-filter-row__toggle button-link">&#9660;</button>
			<button type="button" class="cf-filter-row__remove button-link">&#10005; <?php esc_html_e( 'Remove', 'cf-plugin' ); ?></button>
		</div>

		<div class="cf-filter-row__body">

			<!-- 1. Taxonomy -->
			<div class="cf-field">
				<label><?php esc_html_e( 'Taxonomy', 'cf-plugin' ); ?></label>
				<select name="<?php echo esc_attr( $name ); ?>[taxonomy]" class="cf-select cf-taxonomy-select">
					<option value=""><?php esc_html_e( '— Select —', 'cf-plugin' ); ?></option>
					<?php foreach ( $taxonomies as $slug => $label ) : ?>
						<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $taxonomy, $slug ); ?>>
							<?php echo esc_html( $label ); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>

			<!-- 2. Display type -->
			<div class="cf-field">
				<label><?php esc_html_e( 'Display type', 'cf-plugin' ); ?></label>
				<select name="<?php echo esc_attr( $name ); ?>[label_type]" class="cf-select cf-label-type-select">
					<option value="selector" <?php selected( $label_type, 'selector' ); ?>><?php esc_html_e( 'Selector (native <select> element)', 'cf-plugin' ); ?></option>
					<option value="dropdown" <?php selected( $label_type, 'dropdown' ); ?>><?php esc_html_e( 'Dropdown Label (collapsible styled list)', 'cf-plugin' ); ?></option>
				</select>
				<p class="description"><?php esc_html_e( 'Selector = standard &lt;select&gt; for single value. Dropdown Label = clickable heading that reveals a styled list.', 'cf-plugin' ); ?></p>
			</div>

			<!-- 3. Label text (always shown) -->
			<div class="cf-field">
				<label><?php esc_html_e( 'Label text', 'cf-plugin' ); ?></label>
				<input type="text"
				       name="<?php echo esc_attr( $name ); ?>[label_text]"
				       value="<?php echo esc_attr( $label_text ); ?>"
				       class="regular-text"
				       placeholder="<?php esc_attr_e( 'e.g. Color', 'cf-plugin' ); ?>">
			</div>

			<!-- 4. Dropdown open state (dropdown only) -->
			<div class="cf-field cf-field--dropdown-only" <?php echo $label_type !== 'dropdown' ? 'style="display:none"' : ''; ?>>
				<label><?php esc_html_e( 'Default state', 'cf-plugin' ); ?></label>
				<label class="cf-toggle">
					<input type="checkbox"
					       name="<?php echo esc_attr( $name ); ?>[dropdown_open]"
					       value="1"
					       <?php checked( $dropdown_open ); ?>>
					<?php esc_html_e( 'Open by default', 'cf-plugin' ); ?>
				</label>
			</div>

			<!-- 5. List item style (dropdown only) — all styles support multi-select -->
			<div class="cf-field cf-field--dropdown-only" <?php echo $label_type !== 'dropdown' ? 'style="display:none"' : ''; ?>>
				<label><?php esc_html_e( 'List item style', 'cf-plugin' ); ?></label>
				<div class="cf-radio-group">
					<?php
					$styles = [
						'checkbox' => __( 'Checkbox', 'cf-plugin' ),
						'radio'    => __( 'Radio style (visual only — still multi-select)', 'cf-plugin' ),
						'label'    => __( 'Label / Tag list', 'cf-plugin' ),
					];
					foreach ( $styles as $val => $lbl ) : ?>
						<label class="cf-radio-label">
							<input type="radio"
							       name="<?php echo esc_attr( $name ); ?>[list_style]"
							       value="<?php echo esc_attr( $val ); ?>"
							       <?php checked( $list_style, $val ); ?>>
							<?php echo esc_html( $lbl ); ?>
						</label>
					<?php endforeach; ?>
				</div>
				<p class="description"><?php esc_html_e( 'Radio style is visual only — all list styles use checkboxes internally to allow multi-select. Use logic "Single choice" below to restrict to one value.', 'cf-plugin' ); ?></p>
			</div>

			<!-- 6. Logic -->
			<div class="cf-field">
				<label><?php esc_html_e( 'Filter logic', 'cf-plugin' ); ?></label>
				<div class="cf-radio-group">
					<?php
					$logics = [
						'or'     => __( 'OR — products matching any selected value', 'cf-plugin' ),
						'and'    => __( 'AND — products matching all selected values', 'cf-plugin' ),
						'single' => __( 'Single choice — only one value at a time', 'cf-plugin' ),
					];
					foreach ( $logics as $val => $lbl ) : ?>
						<label class="cf-radio-label">
							<input type="radio"
							       name="<?php echo esc_attr( $name ); ?>[logic]"
							       value="<?php echo esc_attr( $val ); ?>"
							       <?php checked( $logic, $val ); ?>>
							<?php echo esc_html( $lbl ); ?>
						</label>
					<?php endforeach; ?>
				</div>
			</div>

		</div><!-- /.cf-filter-row__body -->
	</div><!-- /.cf-filter-row -->
	<?php
}

// Helpers
function cf_get_available_taxonomies() {
	$result = [];

	if ( function_exists( 'wc_get_attribute_taxonomies' ) ) {
		foreach ( wc_get_attribute_taxonomies() as $attr ) {
			$slug            = wc_attribute_taxonomy_name( $attr->attribute_name );
			$result[ $slug ] = sprintf( __( 'Attribute: %s', 'cf-plugin' ), $attr->attribute_label );
		}
	}

	$wc_taxonomies = [
		'product_cat'   => __( 'Product Categories', 'cf-plugin' ),
		'product_tag'   => __( 'Product Tags', 'cf-plugin' ),
		'product_brand' => __( 'Product Brand', 'cf-plugin' ),
	];
	foreach ( $wc_taxonomies as $slug => $label ) {
		if ( taxonomy_exists( $slug ) ) {
			$result[ $slug ] = $label;
		}
	}

	return apply_filters( 'cf_available_taxonomies', $result );
}

function cf_get_taxonomy_label( $slug ) {
	$taxes = cf_get_available_taxonomies();
	return $taxes[ $slug ] ?? $slug;
}