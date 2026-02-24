<?php
defined( 'ABSPATH' ) || exit;

/**
 * [custom_filter]  — renders the filter form
 * [active_filters] — renders the active chips bar (place it anywhere,
 *                    e.g. inside #filter-shop-wrapper or a separate div)
 *
 * URL params use prefix "cf_" to avoid WooCommerce's own "filter_*" hooks.
 */

// ─────────────────────────────────────────────────────────────────────────────
// Filter form
// ─────────────────────────────────────────────────────────────────────────────
function cf_render_filter_output() {
	$filters  = get_option( 'cf_filters', [] );
	$settings = get_option( 'cf_general_settings', [] );

	if ( empty( $filters ) ) return;

	$show_empty = ! empty( $settings['show_empty'] );
	$show_count = ! empty( $settings['show_count'] );
	$autosubmit = ! empty( $settings['autosubmit'] );
	$use_ajax   = ! empty( $settings['ajax_filter'] );

	$shop_url = function_exists( 'wc_get_page_id' )
		? get_permalink( wc_get_page_id( 'shop' ) )
		: home_url( '/' );
	?>
	<div class="cf-filter"
	     data-autosubmit="<?php echo $autosubmit ? '1' : '0'; ?>"
	     data-ajax="<?php echo $use_ajax ? '1' : '0'; ?>">

		<form class="cf-filter__form" method="get" action="<?php echo esc_url( $shop_url ); ?>">

			<?php foreach ( $filters as $filter ) :
				if ( empty( $filter['taxonomy'] ) ) continue;

				$terms = get_terms( [
					'taxonomy'   => $filter['taxonomy'],
					'hide_empty' => ! $show_empty,
				] );
				if ( is_wp_error( $terms ) || empty( $terms ) ) continue;

				$label_type = $filter['label_type'] ?? 'selector';
				$label_text = ! empty( $filter['label_text'] )
					? $filter['label_text']
					: cf_get_taxonomy_label( $filter['taxonomy'] );
				$list_style = $filter['list_style'] ?? 'checkbox';
				$logic      = $filter['logic']       ?? 'or';
				$is_open    = ! empty( $filter['dropdown_open'] );

				$param_base = 'cf_' . $filter['taxonomy'];
				$is_multi   = ( $logic !== 'single' && $label_type !== 'selector' );
				$param_name = $is_multi ? $param_base . '[]' : $param_base;

				$selected_raw  = $_GET[ $param_base ] ?? [];
				$selected_vals = array_filter( array_map( 'sanitize_text_field', (array) $selected_raw ) );

				$block_classes = array_filter( [
					'cf-filter__block',
					'cf-filter__block--' . $label_type,
					$label_type === 'dropdown' ? 'cf-filter__block--list-' . $list_style : '',
					'cf-filter__block--logic-' . $logic,
				] );
			?>
			<div class="<?php echo esc_attr( implode( ' ', $block_classes ) ); ?>"
			     data-taxonomy="<?php echo esc_attr( $filter['taxonomy'] ); ?>"
			     data-param="<?php echo esc_attr( $param_base ); ?>"
			     data-logic="<?php echo esc_attr( $logic ); ?>">

				<?php if ( $label_type === 'selector' ) : ?>
					<div class="cf-filter__selector-wrap">
						<label class="cf-filter__selector-label"
						       for="cf-sel-<?php echo esc_attr( $filter['taxonomy'] ); ?>">
							<?php echo esc_html( $label_text ); ?>
						</label>
						<select name="<?php echo esc_attr( $param_name ); ?>"
						        id="cf-sel-<?php echo esc_attr( $filter['taxonomy'] ); ?>"
						        class="cf-filter__select"
						        onchange="this.form.submit()">
							<option value="">
								<?php printf( esc_html__( 'All %s', 'cf-plugin' ), esc_html( $label_text ) ); ?>
							</option>
							<?php foreach ( $terms as $term ) :
								$sel = in_array( $term->slug, $selected_vals, true );
							?>
							<option value="<?php echo esc_attr( $term->slug ); ?>"<?php selected( $sel ); ?>>
								<?php echo esc_html( $term->name );
								if ( $show_count ) echo ' (' . absint( $term->count ) . ')'; ?>
							</option>
							<?php endforeach; ?>
						</select>
					</div>

				<?php else : ?>
					<div class="cf-filter__label cf-filter__label--dropdown"
					     role="button"
					     aria-expanded="<?php echo $is_open ? 'true' : 'false'; ?>"
					     tabindex="0">
						<span class="cf-filter__label-text"><?php echo esc_html( $label_text ); ?></span>
						<span class="cf-filter__label-arrow" aria-hidden="true">&#9660;</span>
					</div>

					<div class="cf-filter__list-wrap"<?php echo ! $is_open ? ' style="display:none"' : ''; ?>>
						<ul class="cf-filter__list cf-filter__list--<?php echo esc_attr( $list_style ); ?>">
							<?php foreach ( $terms as $term ) :
								$uid     = 'cf-' . $filter['taxonomy'] . '-' . $term->term_id;
								$checked = in_array( $term->slug, $selected_vals, true );
							?>
							<li class="cf-filter__item">
								<?php if ( $list_style === 'label' ) : ?>
									<label class="cf-filter__label-item<?php echo $checked ? ' is-active' : ''; ?>"
									       for="<?php echo esc_attr( $uid ); ?>">
										<input type="checkbox" id="<?php echo esc_attr( $uid ); ?>"
										       name="<?php echo esc_attr( $param_name ); ?>"
										       value="<?php echo esc_attr( $term->slug ); ?>"
										       class="cf-filter__input cf-sr-only"
										       <?php checked( $checked ); ?>>
										<span class="cf-filter__item-name"><?php echo esc_html( $term->name ); ?></span>
										<?php if ( $show_count ) : ?>
											<span class="cf-filter__count"><?php echo absint( $term->count ); ?></span>
										<?php endif; ?>
									</label>

								<?php elseif ( $list_style === 'radio' ) : ?>
									<label class="cf-filter__radio-label<?php echo $checked ? ' is-checked' : ''; ?>"
									       for="<?php echo esc_attr( $uid ); ?>">
										<span class="cf-filter__radio-dot" aria-hidden="true"></span>
										<input type="checkbox" id="<?php echo esc_attr( $uid ); ?>"
										       name="<?php echo esc_attr( $param_name ); ?>"
										       value="<?php echo esc_attr( $term->slug ); ?>"
										       class="cf-filter__input cf-sr-only cf-radio-visual"
										       <?php checked( $checked ); ?>>
										<span class="cf-filter__item-name"><?php echo esc_html( $term->name ); ?></span>
										<?php if ( $show_count ) : ?>
											<span class="cf-filter__count">(<?php echo absint( $term->count ); ?>)</span>
										<?php endif; ?>
									</label>

								<?php else : ?>
									<label class="cf-filter__checkbox-label"
									       for="<?php echo esc_attr( $uid ); ?>">
										<input type="checkbox" id="<?php echo esc_attr( $uid ); ?>"
										       name="<?php echo esc_attr( $param_name ); ?>"
										       value="<?php echo esc_attr( $term->slug ); ?>"
										       class="cf-filter__input"
										       <?php checked( $checked ); ?>>
										<span class="cf-filter__item-name"><?php echo esc_html( $term->name ); ?></span>
										<?php if ( $show_count ) : ?>
											<span class="cf-filter__count">(<?php echo absint( $term->count ); ?>)</span>
										<?php endif; ?>
									</label>
								<?php endif; ?>
							</li>
							<?php endforeach; ?>
						</ul>
					</div>

				<?php endif; ?>
			</div><!-- /.cf-filter__block -->
			<?php endforeach; ?>

			<?php if ( ! $autosubmit ) : ?>
				<div class="cf-filter__actions">
					<button type="submit" class="cf-filter__submit">
						<?php esc_html_e( 'Apply filters', 'cf-plugin' ); ?>
					</button>
					<a href="<?php echo esc_url( $shop_url ); ?>" class="cf-filter__reset">
						<?php esc_html_e( 'Reset', 'cf-plugin' ); ?>
					</a>
				</div>
			<?php endif; ?>

		</form>
	</div><!-- /.cf-filter -->
	<?php
}

// ─────────────────────────────────────────────────────────────────────────────
// Active filters bar
// Used by [active_filters] shortcode — place anywhere in the template.
// Each chip is a plain <a> link with the value removed from the URL.
// ─────────────────────────────────────────────────────────────────────────────
function cf_render_active_filters_bar( $filters, $shop_url ) {
	$chips = [];

	foreach ( $filters as $filter ) {
		if ( empty( $filter['taxonomy'] ) ) continue;

		$param_base = 'cf_' . $filter['taxonomy'];
		$raw        = $_GET[ $param_base ] ?? null;
		if ( $raw === null || $raw === '' ) continue;

		$selected_vals = array_filter( array_map( 'sanitize_text_field', (array) $raw ) );
		if ( empty( $selected_vals ) ) continue;

		$label_text = ! empty( $filter['label_text'] )
			? $filter['label_text']
			: cf_get_taxonomy_label( $filter['taxonomy'] );

		foreach ( $selected_vals as $slug ) {
			$term = get_term_by( 'slug', $slug, $filter['taxonomy'] );
			if ( ! $term ) continue;

			// Build URL with only this value removed
			$query_args = $_GET;
			$current    = array_values( array_filter(
				(array) ( $query_args[ $param_base ] ?? [] ),
				fn( $v ) => $v !== $slug
			) );
			if ( empty( $current ) ) {
				unset( $query_args[ $param_base ] );
			} else {
				$query_args[ $param_base ] = $current;
			}

			$chips[] = [
				'label'      => $label_text . ': ' . $term->name,
				'remove_url' => add_query_arg( $query_args, $shop_url ),
			];
		}
	}

	$has_chips = ! empty( $chips );
	?>
	<div class="cf-active-filters<?php echo $has_chips ? ' cf-active-filters--visible' : ''; ?>">
		<?php foreach ( $chips as $chip ) : ?>
			<a href="<?php echo esc_url( $chip['remove_url'] ); ?>"
			   class="cf-active-filters__chip">
				<span class="cf-active-filters__chip-text"><?php echo esc_html( $chip['label'] ); ?></span>
				<span class="cf-active-filters__chip-remove" aria-hidden="true">&#10005;</span>
			</a>
		<?php endforeach; ?>

		<?php if ( $has_chips ) : ?>
			<a href="<?php echo esc_url( $shop_url ); ?>" class="cf-active-filters__clear">
				<?php esc_html_e( 'Clear all', 'cf-plugin' ); ?>
			</a>
		<?php endif; ?>
	</div>
	<?php
}