<?php
/**
 * Admin interface — settings page, menus, and asset enqueueing.
 *
 * @package KJMHCG
 */

namespace KJMHCG;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Admin
 */
class Admin {

	/**
	 * Constructor.
	 *
	 * @param \Settings $settings Plugin settings accessor.
	 * @param \Health   $health   Health checks service.
	 * @param \Webhooks $webhooks Webhooks service.
	 */
	public function __construct(
		private Settings $settings,
		private Health $health,
		private Webhooks $webhooks
	) {}

	/**
	 * Register WordPress hooks.
	 */
	public function register_hooks(): void {
		add_action( 'admin_menu', array( $this, 'add_menu_page' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_notices', array( $this, 'maybe_show_notices' ) );
		add_filter( 'plugin_action_links_' . KJMHCG_PLUGIN_BASENAME, array( $this, 'add_action_links' ) );

		// Tools: handle form submissions.
		add_action( 'admin_post_kjmhcg_flush_permalinks', array( $this, 'handle_flush_permalinks' ) );
		add_action( 'admin_post_kjmhcg_export_settings', array( $this, 'handle_export_settings' ) );
		add_action( 'admin_post_kjmhcg_import_settings', array( $this, 'handle_import_settings' ) );
		add_action( 'admin_post_kjmhcg_reset_settings', array( $this, 'handle_reset_settings' ) );
	}

	/**
	 * Register the Settings > Headless CMS Gateway submenu.
	 */
	public function add_menu_page(): void {
		$hook = add_options_page(
			__( 'Headless CMS Gateway Settings', 'kjm-headless-cms-gateway' ),
			__( 'Headless CMS Gateway', 'kjm-headless-cms-gateway' ),
			'manage_options',
			'kjm-headless-cms-gateway',
			array( $this, 'render_settings_page' )
		);

		if ( $hook ) {
			add_action( 'load-' . $hook, array( $this, 'quiet_foreign_notices' ) );
		}
	}

	/**
	 * Keep the plugin screen clean: drop notices and banners that other
	 * plugins print on every admin page. Runs only on this plugin's own
	 * settings screen; the page prints its own status messages.
	 */
	public function quiet_foreign_notices(): void {
		add_action(
			'in_admin_header',
			static function () {
				remove_all_actions( 'admin_notices' );
				remove_all_actions( 'all_admin_notices' );
				remove_all_actions( 'user_admin_notices' );
				remove_all_actions( 'network_admin_notices' );
			},
			PHP_INT_MAX
		);
	}

	/**
	 * Cache-busting version for a plugin asset: plugin version plus the
	 * file's modification time, so browsers fetch edited files right away.
	 *
	 * @param string $relative_path Path relative to the plugin directory.
	 * @return string
	 */
	private function asset_version( string $relative_path ): string {
		$mtime = @filemtime( KJMHCG_PLUGIN_DIR . $relative_path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		return $mtime ? KJMHCG_VERSION . '.' . $mtime : KJMHCG_VERSION;
	}

	/**
	 * Enqueue admin CSS and JS only on the plugin page.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function enqueue_assets( string $hook ): void {
		// Dashboard widget assets.
		if ( 'index.php' === $hook ) {
			wp_enqueue_style(
				'kjmhcg-admin',
				KJMHCG_PLUGIN_URL . 'assets/css/admin.css',
				array(),
				$this->asset_version( 'assets/css/admin.css' )
			);
			return;
		}

		if ( 'settings_page_kjm-headless-cms-gateway' !== $hook ) {
			return;
		}

		wp_enqueue_style(
			'kjmhcg-admin',
			KJMHCG_PLUGIN_URL . 'assets/css/admin.css',
			array(),
			$this->asset_version( 'assets/css/admin.css' )
		);

		wp_enqueue_script(
			'kjmhcg-admin',
			KJMHCG_PLUGIN_URL . 'assets/js/admin.js',
			array( 'jquery', 'jquery-ui-sortable' ),
			$this->asset_version( 'assets/js/admin.js' ),
			true
		);

		wp_localize_script(
			'kjmhcg-admin',
			'kjmhcgAdmin',
			array(
				'ajaxUrl'       => admin_url( 'admin-ajax.php' ),
				'healthNonce'   => wp_create_nonce( 'kjmhcg_health_nonce' ),
				'webhooksNonce' => wp_create_nonce( 'kjmhcg_webhooks_nonce' ),
				'i18n'          => array(
					'checking'       => __( 'Checking…', 'kjm-headless-cms-gateway' ),
					'runCheck'       => __( 'Run Check', 'kjm-headless-cms-gateway' ),
					'pass'           => __( 'Pass', 'kjm-headless-cms-gateway' ),
					'fail'           => __( 'Fail', 'kjm-headless-cms-gateway' ),
					'info'           => __( 'Info', 'kjm-headless-cms-gateway' ),
					'clearCache'     => __( 'Clear Cache', 'kjm-headless-cms-gateway' ),
					'cacheCleared'   => __( 'Cache cleared.', 'kjm-headless-cms-gateway' ),
					'error'          => __( 'An error occurred.', 'kjm-headless-cms-gateway' ),
					'save'           => __( 'Save Webhook', 'kjm-headless-cms-gateway' ),
					'saving'         => __( 'Saving…', 'kjm-headless-cms-gateway' ),
					'delete'         => __( 'Delete', 'kjm-headless-cms-gateway' ),
					'deleting'       => __( 'Deleting…', 'kjm-headless-cms-gateway' ),
					'confirmDelete'  => __( 'Delete this webhook? This cannot be undone.', 'kjm-headless-cms-gateway' ),
					'sendTest'       => __( 'Send Test', 'kjm-headless-cms-gateway' ),
					'sendingTest'    => __( 'Sending…', 'kjm-headless-cms-gateway' ),
					'testPass'       => __( 'Success', 'kjm-headless-cms-gateway' ),
					'testFail'       => __( 'Failed', 'kjm-headless-cms-gateway' ),
					'generateSecret' => __( 'Generate', 'kjm-headless-cms-gateway' ),
					'generating'     => __( 'Generating…', 'kjm-headless-cms-gateway' ),
					'showSecret'     => __( 'Show', 'kjm-headless-cms-gateway' ),
					'hideSecret'     => __( 'Hide', 'kjm-headless-cms-gateway' ),
					'addWebhook'     => __( 'Add New Webhook', 'kjm-headless-cms-gateway' ),
					'editWebhook'    => __( 'Edit Webhook', 'kjm-headless-cms-gateway' ),
					'cancel'         => __( 'Cancel', 'kjm-headless-cms-gateway' ),
					'keepExisting'   => __( '(leave blank to keep the existing secret)', 'kjm-headless-cms-gateway' ),
					'noTriggers'     => __( 'Select at least one trigger.', 'kjm-headless-cms-gateway' ),
					'quickSetupName' => __( 'Frontend Revalidation', 'kjm-headless-cms-gateway' ),
					'linkLabel'      => __( 'Label', 'kjm-headless-cms-gateway' ),
					'linkUrl'        => __( '/about or https://…', 'kjm-headless-cms-gateway' ),
				),
			)
		);
	}

	/**
	 * Show an admin notice when headless mode is active without a frontend URL.
	 */
	public function maybe_show_notices(): void {
		$screen = get_current_screen();
		if ( ! $screen || 'settings_page_kjm-headless-cms-gateway' === $screen->id ) {
			return;
		}

		if ( $this->settings->is_headless() && empty( $this->settings->frontend_url() ) ) {
			echo '<div class="notice notice-warning is-dismissible"><p>';
			echo wp_kses_post(
				sprintf(
				/* translators: %s: link to settings page */
					__( '<strong>Headless CMS Gateway:</strong> Headless mode is active but no Frontend URL is configured. <a href="%s">Configure now</a>.', 'kjm-headless-cms-gateway' ),
					esc_url( admin_url( 'options-general.php?page=kjm-headless-cms-gateway' ) )
				)
			);
			echo '</p></div>';
		}
	}

	/**
	 * Add "Settings" link on the Plugins list page.
	 *
	 * @param array $links Existing action links.
	 * @return array
	 */
	public function add_action_links( array $links ): array {
		$settings_link = '<a href="' . esc_url( admin_url( 'options-general.php?page=kjm-headless-cms-gateway' ) ) . '">'
			. esc_html__( 'Settings', 'kjm-headless-cms-gateway' ) . '</a>';
		array_unshift( $links, $settings_link );
		return $links;
	}

	/**
	 * Render the main settings page.
	 */
	public function render_settings_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$settings = $this->settings;
		$health   = $this->health;
		$webhooks = $this->webhooks;
		include KJMHCG_PLUGIN_DIR . 'templates/admin-page.php';
	}

	// -------------------------------------------------------------------------
	// Tool handlers
	// -------------------------------------------------------------------------

	/**
	 * Flush rewrite rules.
	 */
	public function handle_flush_permalinks(): void {
		check_admin_referer( 'kjmhcg_tools_nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'kjm-headless-cms-gateway' ) );
		}

		flush_rewrite_rules();
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'    => 'kjm-headless-cms-gateway',
					'tab'     => 'tools',
					'flushed' => '1',
				),
				admin_url( 'options-general.php' )
			)
		);
		exit;
	}

	/**
	 * Export all plugin settings as a JSON file download.
	 */
	public function handle_export_settings(): void {
		check_admin_referer( 'kjmhcg_tools_nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'kjm-headless-cms-gateway' ) );
		}

		$export = array( 'kjmhcg_version' => KJMHCG_VERSION );
		foreach ( $this->settings->option_keys() as $key ) {
			$export[ $key ] = $this->settings->get( $key );
		}
		$export += array(
			// Secrets stripped — a downloadable JSON file shouldn't carry live credentials.
			'kjmhcg_webhooks' => array_map(
				function ( array $webhook ): array {
					$webhook['secret'] = '';
					return $webhook;
				},
				$this->webhooks->get_all()
			),
		);

		nocache_headers();
		header( 'Content-Type: application/json' );
		header( 'Content-Disposition: attachment; filename="kjmhcg-settings-' . gmdate( 'Y-m-d' ) . '.json"' );
		echo wp_json_encode( $export, JSON_PRETTY_PRINT );
		exit;
	}

	/**
	 * Import settings from an uploaded JSON file.
	 */
	public function handle_import_settings(): void {
		check_admin_referer( 'kjmhcg_tools_nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'kjm-headless-cms-gateway' ) );
		}

		if ( empty( $_FILES['kjmhcg_import_file']['tmp_name'] ) ) {
			wp_safe_redirect(
				add_query_arg(
					array(
						'page'         => 'kjm-headless-cms-gateway',
						'tab'          => 'tools',
						'import_error' => '1',
					),
					admin_url( 'options-general.php' )
				)
			);
			exit;
		}

		$file_path = sanitize_text_field( wp_unslash( $_FILES['kjmhcg_import_file']['tmp_name'] ) );
		$file_size = isset( $_FILES['kjmhcg_import_file']['size'] ) ? absint( $_FILES['kjmhcg_import_file']['size'] ) : 0;

		// Only accept a genuine HTTP upload of a reasonably sized file.
		if ( ! is_uploaded_file( $file_path ) || $file_size > 512 * KB_IN_BYTES ) {
			wp_safe_redirect(
				add_query_arg(
					array(
						'page'         => 'kjm-headless-cms-gateway',
						'tab'          => 'tools',
						'import_error' => '1',
					),
					admin_url( 'options-general.php' )
				)
			);
			exit;
		}

		$content = file_get_contents( $file_path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reading the PHP upload temp file; WP_Filesystem is not needed for a read of an uploaded file.
		$data    = json_decode( (string) $content, true );

		if ( ! is_array( $data ) ) {
			wp_safe_redirect(
				add_query_arg(
					array(
						'page'         => 'kjm-headless-cms-gateway',
						'tab'          => 'tools',
						'import_error' => '1',
					),
					admin_url( 'options-general.php' )
				)
			);
			exit;
		}

		// Every value goes through the same per-option sanitizer that the
		// settings page uses (see Settings::schema()), so an imported URL,
		// origin list, toggle or enum is validated exactly as if it had been
		// saved from its own form field. Unknown keys and non-scalar values
		// are ignored.
		foreach ( $this->settings->option_keys() as $key ) {
			if ( ! array_key_exists( $key, $data ) ) {
				continue;
			}
			$clean = $this->settings->sanitize_value( $key, $data[ $key ] );
			if ( null !== $clean ) {
				update_option( $key, $clean );
			}
		}

		// Webhooks are an array, not a scalar, and never carry secrets in the
		// export file. sanitize_import() runs each record through the same
		// validation as the webhook builder (valid URL, known triggers, a
		// template that renders for every selected trigger) instead of
		// trusting the uploaded file's contents directly, and preserves the
		// existing secret for a matching id.
		if ( isset( $data['kjmhcg_webhooks'] ) && is_array( $data['kjmhcg_webhooks'] ) ) {
			$imported = $this->webhooks->sanitize_import( $data['kjmhcg_webhooks'] );
			update_option( 'kjmhcg_webhooks', $imported, false );
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'     => 'kjm-headless-cms-gateway',
					'tab'      => 'tools',
					'imported' => '1',
				),
				admin_url( 'options-general.php' )
			)
		);
		exit;
	}

	/**
	 * Reset all settings to their defaults.
	 */
	public function handle_reset_settings(): void {
		check_admin_referer( 'kjmhcg_tools_nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'kjm-headless-cms-gateway' ) );
		}

		// Require the current user's password to confirm a destructive,
		// irreversible action — a nonce only proves the request came from
		// this site's admin UI, not that the person at the keyboard right
		// now intends this specific action.
		// Passwords are compared, never stored or output, and must not be
		// altered by a text sanitizer (that would break passwords containing
		// characters such as "<" or "%"). The nonce is verified above.
		$password     = isset( $_POST['kjmhcg_reset_password'] ) ? (string) wp_unslash( $_POST['kjmhcg_reset_password'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.NonceVerification.Missing
		$current_user = wp_get_current_user();

		if ( '' === $password || ! wp_check_password( $password, $current_user->user_pass, $current_user->ID ) ) {
			wp_safe_redirect(
				add_query_arg(
					array(
						'page'        => 'kjm-headless-cms-gateway',
						'tab'         => 'tools',
						'reset_error' => '1',
					),
					admin_url( 'options-general.php' )
				)
			);
			exit;
		}

		$keys   = $this->settings->option_keys();
		$keys[] = 'kjmhcg_webhooks';

		foreach ( $keys as $key ) {
			delete_option( $key );
		}

		// Re-run activation to restore defaults.
		require_once KJMHCG_PLUGIN_DIR . 'includes/class-activator.php';
		Activator::activate();

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'  => 'kjm-headless-cms-gateway',
					'reset' => '1',
				),
				admin_url( 'options-general.php' )
			)
		);
		exit;
	}
}
