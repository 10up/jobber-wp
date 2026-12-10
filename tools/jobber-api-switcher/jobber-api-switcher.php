<?php
/**
 * Plugin Name:       Jobber API Switcher (testing only)
 * Description:       Switches the Jobber plugin between the production and staging middleware, so middleware changes can be tested on a WordPress site before release. Not for live sites.
 * Version:           1.0.0
 * Requires at least: 6.9
 * Requires PHP:      7.4
 * Author:            10up
 * Author URI:        https://10up.com
 * License:           GPL-2.0-or-later
 * License URI:       https://spdx.org/licenses/GPL-2.0-or-later.html
 *
 * @package JobberApiSwitcher
 */

namespace JobberApiSwitcher;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const OPTION = 'jobber_api_switcher_environment';
const ACTION = 'jobber_api_switcher_save';

/**
 * Get the middleware environments the site can switch between.
 *
 * @return array<string, array{label: string, url: string}> Environments keyed by slug.
 */
function get_environments(): array {
	$environments = [
		'production' => [
			'label' => __( 'Production', 'jobber-api-switcher' ),
			'url'   => 'https://jobber-prod.10upmanaged.io',
		],
		'staging'    => [
			'label' => __( 'Staging', 'jobber-api-switcher' ),
			'url'   => 'https://jobber-stage.10upmanaged.io',
		],
	];

	/**
	 * Filter the middleware environments, for example to add a local middleware.
	 *
	 * @param array<string, array{label: string, url: string}> $environments Environments keyed by slug.
	 */
	return (array) apply_filters( 'jobber_api_switcher_environments', $environments );
}

/**
 * Get the selected environment slug. Falls back to production.
 *
 * @return string Environment slug.
 */
function get_selected_environment(): string {
	$selected = (string) get_option( OPTION, 'production' );

	return isset( get_environments()[ $selected ] ) ? $selected : 'production';
}

/**
 * Whether JOBBER_API_URL was defined before this plugin ran, for example in wp-config.php.
 *
 * @return bool
 */
function is_defined_elsewhere(): bool {
	return defined( 'JOBBER_API_URL' ) && ! defined( 'JOBBER_API_SWITCHER_DEFINED' );
}

/**
 * Define JOBBER_API_URL for the selected environment.
 *
 * Production defines nothing, so the Jobber plugin uses its own default.
 * A value already set elsewhere always wins.
 *
 * @return void
 */
function define_api_url() {
	if ( defined( 'JOBBER_API_URL' ) ) {
		return;
	}

	$selected = get_selected_environment();

	if ( 'production' === $selected ) {
		return;
	}

	define( 'JOBBER_API_URL', untrailingslashit( get_environments()[ $selected ]['url'] ) );
	define( 'JOBBER_API_SWITCHER_DEFINED', true );
}
define_api_url();

/**
 * Get the middleware URL the Jobber plugin uses right now.
 *
 * @return string
 */
function get_current_url(): string {
	if ( defined( 'JOBBER_API_URL' ) ) {
		return (string) \JOBBER_API_URL;
	}

	return get_environments()['production']['url'];
}

/**
 * Add the settings page under Tools.
 *
 * @return void
 */
function add_page() {
	add_management_page(
		__( 'Jobber API Switcher', 'jobber-api-switcher' ),
		__( 'Jobber API', 'jobber-api-switcher' ),
		'manage_options',
		'jobber-api-switcher',
		__NAMESPACE__ . '\\render_page'
	);
}
add_action( 'admin_menu', __NAMESPACE__ . '\\add_page' );

/**
 * Render the settings page.
 *
 * @return void
 */
function render_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$selected = get_selected_environment();
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Jobber API Switcher', 'jobber-api-switcher' ); ?></h1>

		<?php if ( isset( $_GET['updated'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
			<div class="notice notice-success is-dismissible">
				<p><?php esc_html_e( 'Environment saved. Connect the Jobber plugin again if it shows as disconnected.', 'jobber-api-switcher' ); ?></p>
			</div>
		<?php endif; ?>

		<p>
			<?php esc_html_e( 'Current middleware:', 'jobber-api-switcher' ); ?>
			<code><?php echo esc_html( get_current_url() ); ?></code>
		</p>

		<?php if ( is_defined_elsewhere() ) : ?>
			<div class="notice notice-warning inline">
				<p><?php esc_html_e( 'JOBBER_API_URL is already set elsewhere, probably in wp-config.php. That value wins, so this setting has no effect until you remove it.', 'jobber-api-switcher' ); ?></p>
			</div>
		<?php endif; ?>

		<div class="notice notice-info inline">
			<p><?php esc_html_e( 'Disconnect the Jobber plugin before you switch, then connect again. Each middleware keeps its own connections, so a connection made on one does not work on the other.', 'jobber-api-switcher' ); ?></p>
			<p><?php esc_html_e( 'To connect, the middleware must reach this site over the internet. On a local site, open a temporary tunnel (for example cloudflared) and set the site URL to the tunnel address while you connect. After that, you can set the site URL back.', 'jobber-api-switcher' ); ?></p>
		</div>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="<?php echo esc_attr( ACTION ); ?>" />
			<?php wp_nonce_field( ACTION ); ?>

			<fieldset>
				<legend class="screen-reader-text"><?php esc_html_e( 'Middleware environment', 'jobber-api-switcher' ); ?></legend>
				<?php foreach ( get_environments() as $slug => $environment ) : ?>
					<p>
						<label>
							<input type="radio" name="environment" value="<?php echo esc_attr( $slug ); ?>" <?php checked( $selected, $slug ); ?> />
							<?php echo esc_html( $environment['label'] ); ?>
							<code><?php echo esc_html( $environment['url'] ); ?></code>
						</label>
					</p>
				<?php endforeach; ?>
			</fieldset>

			<?php submit_button( __( 'Save environment', 'jobber-api-switcher' ) ); ?>
		</form>
	</div>
	<?php
}

/**
 * Save the selected environment.
 *
 * @return void
 */
function save() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to change this setting.', 'jobber-api-switcher' ), 403 );
	}

	check_admin_referer( ACTION );

	$environment = isset( $_POST['environment'] ) ? sanitize_key( wp_unslash( $_POST['environment'] ) ) : 'production';

	if ( ! isset( get_environments()[ $environment ] ) ) {
		$environment = 'production';
	}

	update_option( OPTION, $environment, false );

	wp_safe_redirect( add_query_arg( 'updated', '1', admin_url( 'tools.php?page=jobber-api-switcher' ) ) );
	exit;
}
add_action( 'admin_post_' . ACTION, __NAMESPACE__ . '\\save' );

/**
 * Show the current environment in the admin bar, so nobody forgets the site is on staging.
 *
 * @param \WP_Admin_Bar $admin_bar The admin bar.
 *
 * @return void
 */
function admin_bar( $admin_bar ) {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$selected = get_selected_environment();
	$label    = is_defined_elsewhere()
		? __( 'Jobber API: set in wp-config', 'jobber-api-switcher' )
		/* translators: %s: environment name, for example Staging. */
		: sprintf( __( 'Jobber API: %s', 'jobber-api-switcher' ), get_environments()[ $selected ]['label'] );

	$admin_bar->add_node(
		[
			'id'    => 'jobber-api-switcher',
			'title' => esc_html( $label ),
			'href'  => admin_url( 'tools.php?page=jobber-api-switcher' ),
		]
	);
}
add_action( 'admin_bar_menu', __NAMESPACE__ . '\\admin_bar', 100 );
