<?php
defined( 'ABSPATH' ) || exit;

add_action( 'admin_post_cf_save_settings', 'cf_save_general_settings' );
function cf_save_general_settings() {
	check_admin_referer( 'cf_save_settings' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Unauthorized' );
	}

	$settings = [
		'ajax_filter'        => ! empty( $_POST['ajax_filter'] ),
		'autosubmit'         => ! empty( $_POST['autosubmit'] ),
		'show_empty'         => ! empty( $_POST['show_empty'] ),
		'show_count'         => ! empty( $_POST['show_count'] ),
		'show_active_filters'=> ! empty( $_POST['show_active_filters'] ),
	];

	update_option( 'cf_general_settings', $settings );
	wp_redirect( admin_url( 'admin.php?page=cf-settings&tab=settings&saved=1' ) );
	exit;
}

function cf_render_tab_settings() {
	$s = get_option( 'cf_general_settings', [
		'ajax_filter'         => true,
		'autosubmit'          => true,
		'show_empty'          => false,
		'show_count'          => true,
		'show_active_filters' => false,
	] );
	?>

	<?php if ( isset( $_GET['saved'] ) ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Settings saved.', 'cf-plugin' ); ?></p></div>
	<?php endif; ?>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php wp_nonce_field( 'cf_save_settings' ); ?>
		<input type="hidden" name="action" value="cf_save_settings">

		<table class="form-table cf-settings-table" role="presentation">


			<tr>
				<th scope="row"><?php esc_html_e( 'Autosubmit', 'cf-plugin' ); ?></th>
				<td>
					<label class="cf-toggle">
						<input type="checkbox" name="autosubmit" value="1" <?php checked( $s['autosubmit'] ?? false ); ?>>
						<span class="cf-toggle__track"></span>
					</label>
					<p class="description"><?php esc_html_e( 'Apply filter automatically on selection, without a button.', 'cf-plugin' ); ?></p>
				</td>
			</tr>

			<tr>
				<th scope="row"><?php esc_html_e( 'Show empty terms', 'cf-plugin' ); ?></th>
				<td>
					<label class="cf-toggle">
						<input type="checkbox" name="show_empty" value="1" <?php checked( $s['show_empty'] ?? false ); ?>>
						<span class="cf-toggle__track"></span>
					</label>
					<p class="description"><?php esc_html_e( 'Display taxonomy terms that have no associated products.', 'cf-plugin' ); ?></p>
				</td>
			</tr>

			<tr>
				<th scope="row"><?php esc_html_e( 'Show product count', 'cf-plugin' ); ?></th>
				<td>
					<label class="cf-toggle">
						<input type="checkbox" name="show_count" value="1" <?php checked( $s['show_count'] ?? true ); ?>>
						<span class="cf-toggle__track"></span>
					</label>
					<p class="description"><?php esc_html_e( 'Show number of matching products next to each term.', 'cf-plugin' ); ?></p>
				</td>
			</tr>

			<tr>
				<th scope="row"><?php esc_html_e( 'Show active filters bar', 'cf-plugin' ); ?></th>
				<td>
					<label class="cf-toggle">
						<input type="checkbox" name="show_active_filters" value="1" <?php checked( $s['show_active_filters'] ?? false ); ?>>
						<span class="cf-toggle__track"></span>
					</label>
					<p class="description"><?php esc_html_e( 'Enter shortcode [active_filters] to place block with active filters.Show active filter chips above the product grid. Each chip removes that filter when clicked. Includes a "Clear all" button.', 'cf-plugin' ); ?></p>
				</td>
			</tr>

		</table>

		<div class="cf-settings-shortcode">
			<h3><?php esc_html_e( 'Shortcode', 'cf-plugin' ); ?></h3>
			<p><?php esc_html_e( 'Place this shortcode anywhere on your site to display the filter:', 'cf-plugin' ); ?></p>
			<code class="cf-shortcode-block">[custom_filter]</code>
		</div>

		<p class="submit">
			<button type="submit" class="button button-primary"><?php esc_html_e( 'Save Settings', 'cf-plugin' ); ?></button>
		</p>
	</form>
	<?php
}