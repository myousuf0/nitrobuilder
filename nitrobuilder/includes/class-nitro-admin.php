<?php
/**
 * Admin menu + settings page.
 *
 * @package Nitro
 */

namespace Nitro;

defined( 'ABSPATH' ) || exit;

/**
 * Admin.
 */
class Admin {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_nitro_save_settings', array( __CLASS__, 'save' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( NITRO_FILE ), array( __CLASS__, 'links' ) );
	}

	/**
	 * Plugin links.
	 *
	 * @param array $l Links.
	 * @return array
	 */
	public static function links( $l ) {
		array_unshift( $l, '<a href="' . esc_url( admin_url( 'admin.php?page=nitrobuilder' ) ) . '">' . esc_html__( 'Theme Builder', 'nitrobuilder' ) . '</a> | <a href="' . esc_url( admin_url( 'admin.php?page=nitrobuilder-settings' ) ) . '">' . esc_html__( 'Settings', 'nitrobuilder' ) . '</a>' );
		return $l;
	}

	/**
	 * Menu.
	 */
	public static function menu() {
		add_menu_page( 'NitroBuilder', 'NitroBuilder', 'manage_options', 'nitrobuilder', array( __CLASS__, 'dashboard' ), 'dashicons-layout', 58 );
		add_submenu_page( 'nitrobuilder', __( 'Theme Builder', 'nitrobuilder' ), __( 'Theme Builder', 'nitrobuilder' ), 'manage_options', 'nitrobuilder', array( __CLASS__, 'dashboard' ) );
		add_submenu_page( 'nitrobuilder', __( 'Settings', 'nitrobuilder' ), __( 'Settings', 'nitrobuilder' ), 'manage_options', 'nitrobuilder-settings', array( __CLASS__, 'page' ) );
	}

	/**
	 * Save.
	 */
	public static function save() {
		check_admin_referer( 'nitro_save_settings' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Forbidden', 'nitrobuilder' ), 403 );
		}
		$in = isset( $_POST['nitro'] ) ? map_deep( wp_unslash( $_POST['nitro'] ), 'sanitize_text_field' ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		// Checkbox groups that may be absent.
		$cur = Settings::all();
		foreach ( array( 'enabled', 'smooth_touch', 'anchors', 'gsap_sync' ) as $k ) {
			$in['lenis'][ $k ] = ! empty( $in['lenis'][ $k ] );
		}
		foreach ( array( 'google_fonts', 'lazy_images', 'load_fa' ) as $k ) {
			$in['performance'][ $k ] = ! empty( $in['performance'][ $k ] );
		}
		$in['colors'] = $cur['colors'];
		update_option( Settings::OPT, Settings::sanitize( $in ) );
		wp_safe_redirect( add_query_arg( 'updated', '1', admin_url( 'admin.php?page=nitrobuilder-settings' ) ) );
		exit;
	}

	/**
	 * Dashboard assets.
	 *
	 * @param string $hook Admin page hook.
	 */
	public static function assets( $hook ) {
		if ( 'toplevel_page_nitrobuilder' !== $hook && false === strpos( (string) $hook, 'nitrobuilder_page_nitrobuilder' ) ) {
			return;
		}
		wp_enqueue_style( 'nitro-admin', NITRO_URL . 'assets/css/admin.css', array(), NITRO_VERSION );
		if ( 'toplevel_page_nitrobuilder' === $hook ) {
			wp_enqueue_script( 'nitro-admin', NITRO_URL . 'assets/js/admin.js', array(), NITRO_VERSION, true );
			wp_add_inline_script(
				'nitro-admin',
				'window.NitroAdmin=' . wp_json_encode(
					array(
						'rest'   => esc_url_raw( rest_url( Rest::NS . '/' ) ),
						'nonce'  => wp_create_nonce( 'wp_rest' ),
						'siteUrl' => home_url( '/' ),
						'i18n'   => array( 'confirmDelete' => __( 'Delete this template permanently?', 'nitrobuilder' ) ),
					)
				) . ';',
				'before'
			);
		}
	}

	/**
	 * Theme Builder dashboard (rendered by assets/js/admin.js).
	 */
	public static function dashboard() {
		?>
		<div class="wrap nitro-dash-wrap">
			<h1 class="screen-reader-text"><?php esc_html_e( 'NitroBuilder Theme Builder', 'nitrobuilder' ); ?></h1>
			<div id="nitro-dash"><p><?php esc_html_e( 'Loading…', 'nitrobuilder' ); ?></p></div>
			<noscript><p><?php esc_html_e( 'JavaScript is required for the Theme Builder dashboard.', 'nitrobuilder' ); ?></p></noscript>
		</div>
		<?php
	}

	/**
	 * Settings page.
	 */
	public static function page() {
		$s   = Settings::all();
		$l   = $s['lenis'];
		$chk = function ( $v ) {
			return $v ? ' checked' : '';
		};
		?>
		<div class="wrap">
			<h1>NitroBuilder</h1>
			<?php if ( isset( $_GET['updated'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Settings saved.', 'nitrobuilder' ); ?></p></div>
			<?php endif; ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="nitro_save_settings">
				<?php wp_nonce_field( 'nitro_save_settings' ); ?>
				<h2><?php esc_html_e( 'Smooth scroll (Lenis)', 'nitrobuilder' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr><th><?php esc_html_e( 'Enable Lenis', 'nitrobuilder' ); ?></th><td><label><input type="checkbox" name="nitro[lenis][enabled]" value="1"<?php echo $chk( $l['enabled'] ); // phpcs:ignore ?>> <?php esc_html_e( 'Smooth scrolling globally (can be overridden per page in the editor)', 'nitrobuilder' ); ?></label></td></tr>
					<tr><th><?php esc_html_e( 'Apply to', 'nitrobuilder' ); ?></th><td><select name="nitro[lenis][scope]"><option value="all"<?php selected( $l['scope'], 'all' ); ?>><?php esc_html_e( 'Entire site', 'nitrobuilder' ); ?></option><option value="builder"<?php selected( $l['scope'], 'builder' ); ?>><?php esc_html_e( 'Pages built with NitroBuilder only', 'nitrobuilder' ); ?></option></select></td></tr>
					<tr><th><?php esc_html_e( 'Library source', 'nitrobuilder' ); ?></th><td><select name="nitro[lenis][source]"><option value="auto"<?php selected( $l['source'], 'auto' ); ?>>Auto (existing "lenis" script → bundled file)</option><option value="local"<?php selected( $l['source'], 'local' ); ?>>Bundled file (assets/vendor/lenis.min.js)</option></select></td></tr>
					<tr><th><?php esc_html_e( 'Easing mode', 'nitrobuilder' ); ?></th><td><select name="nitro[lenis][mode]"><option value="duration"<?php selected( $l['mode'], 'duration' ); ?>>Duration</option><option value="lerp"<?php selected( $l['mode'], 'lerp' ); ?>>Lerp</option></select> <input type="number" step="0.1" min="0.1" max="5" name="nitro[lenis][duration]" value="<?php echo esc_attr( $l['duration'] ); ?>"> s &nbsp; lerp <input type="number" step="0.01" min="0.01" max="1" name="nitro[lenis][lerp]" value="<?php echo esc_attr( $l['lerp'] ); ?>"></td></tr>
					<tr><th><?php esc_html_e( 'Multipliers', 'nitrobuilder' ); ?></th><td>wheel <input type="number" step="0.1" name="nitro[lenis][wheel_multiplier]" value="<?php echo esc_attr( $l['wheel_multiplier'] ); ?>"> touch <input type="number" step="0.1" name="nitro[lenis][touch_multiplier]" value="<?php echo esc_attr( $l['touch_multiplier'] ); ?>"></td></tr>
					<tr><th><?php esc_html_e( 'Options', 'nitrobuilder' ); ?></th><td>
						<label><input type="checkbox" name="nitro[lenis][smooth_touch]" value="1"<?php echo $chk( $l['smooth_touch'] ); // phpcs:ignore ?>> <?php esc_html_e( 'Smooth touch devices', 'nitrobuilder' ); ?></label><br>
						<label><input type="checkbox" name="nitro[lenis][anchors]" value="1"<?php echo $chk( $l['anchors'] ); // phpcs:ignore ?>> <?php esc_html_e( 'Smooth anchor links', 'nitrobuilder' ); ?></label> — <?php esc_html_e( 'offset', 'nitrobuilder' ); ?> <input type="number" name="nitro[lenis][anchor_offset]" value="<?php echo esc_attr( $l['anchor_offset'] ); ?>" style="width:80px"> px<br>
						<label><input type="checkbox" name="nitro[lenis][gsap_sync]" value="1"<?php echo $chk( $l['gsap_sync'] ); // phpcs:ignore ?>> <?php esc_html_e( 'Sync with GSAP ScrollTrigger when present', 'nitrobuilder' ); ?></label>
					</td></tr>
				</table>
				<h2><?php esc_html_e( 'General & performance', 'nitrobuilder' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr><th><?php esc_html_e( 'Post types', 'nitrobuilder' ); ?></th><td>
						<?php foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $pt ) : if ( 'attachment' === $pt->name ) { continue; } ?>
							<label style="margin-right:12px"><input type="checkbox" name="nitro[post_types][]" value="<?php echo esc_attr( $pt->name ); ?>"<?php echo $chk( in_array( $pt->name, $s['post_types'], true ) ); // phpcs:ignore ?>> <?php echo esc_html( $pt->labels->name ); ?></label>
						<?php endforeach; ?>
					</td></tr>
					<tr><th><?php esc_html_e( 'Content width', 'nitrobuilder' ); ?></th><td><input type="number" name="nitro[content_width]" value="<?php echo esc_attr( $s['content_width'] ); ?>"> px</td></tr>
					<tr><th><?php esc_html_e( 'Fonts', 'nitrobuilder' ); ?></th><td>Heading <input name="nitro[fonts][heading]" value="<?php echo esc_attr( $s['fonts']['heading'] ); ?>"> Body <input name="nitro[fonts][body]" value="<?php echo esc_attr( $s['fonts']['body'] ); ?>"></td></tr>
					<tr><th><?php esc_html_e( 'Performance', 'nitrobuilder' ); ?></th><td>
						<label><input type="checkbox" name="nitro[performance][google_fonts]" value="1"<?php echo $chk( $s['performance']['google_fonts'] ); // phpcs:ignore ?>> <?php esc_html_e( 'Load Google Fonts (disable for GDPR / self-hosted fonts)', 'nitrobuilder' ); ?></label><br>
						<label><input type="checkbox" name="nitro[performance][lazy_images]" value="1"<?php echo $chk( $s['performance']['lazy_images'] ); // phpcs:ignore ?>> <?php esc_html_e( 'Lazy-load images', 'nitrobuilder' ); ?></label><br>
						<label><input type="checkbox" name="nitro[performance][load_fa]" value="1"<?php echo $chk( $s['performance']['load_fa'] ); // phpcs:ignore ?>> <?php esc_html_e( 'Load Font Awesome (for custom "fa-solid fa-…" icon classes)', 'nitrobuilder' ); ?></label>
					</td></tr>
				</table>
				<?php submit_button(); ?>
			</form>
			<h2><?php esc_html_e( 'Detected integrations', 'nitrobuilder' ); ?></h2>
			<p>
			<?php
			foreach ( Compat::map() as $slug => $m ) {
				echo '<span style="display:inline-block;margin:2px 6px 2px 0;padding:2px 8px;border-radius:12px;background:' . ( Compat::is_active( $slug ) ? '#d1fae5' : '#f1f5f9' ) . '">' . esc_html( $m[0] ) . '</span>';
			}
			?>
			</p>
		</div>
		<?php
	}
}
