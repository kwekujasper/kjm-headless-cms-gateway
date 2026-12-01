<?php
/**
 * Admin settings page template.
 *
 * @package KJMHCG
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// This is an included template — its top-level variables are locals scoped
// to the calling method, not real WordPress globals.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

// Resolve active tab.
$active_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'general'; // phpcs:ignore WordPress.Security.NonceVerification

$kjmhcg_tabs = array(
	'general'  => __( 'General', 'kjm-headless-cms-gateway' ),
	'content'  => __( 'Content', 'kjm-headless-cms-gateway' ),
	'seo'      => __( 'SEO', 'kjm-headless-cms-gateway' ),
	'features' => __( 'Features', 'kjm-headless-cms-gateway' ),
	'api'      => __( 'API & CORS', 'kjm-headless-cms-gateway' ),
	'webhooks' => __( 'Webhooks', 'kjm-headless-cms-gateway' ),
	'health'   => __( 'Health', 'kjm-headless-cms-gateway' ),
	'tools'    => __( 'Tools', 'kjm-headless-cms-gateway' ),
);

// Notices (printed below the page header, see .wp-header-end).
ob_start();
if ( isset( $_GET['flushed'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification
	echo '<div class="notice notice-success inline kjmhcg-notice"><p>' . esc_html__( 'Permalink structure flushed.', 'kjm-headless-cms-gateway' ) . '</p></div>';
endif;
if ( isset( $_GET['imported'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification
	echo '<div class="notice notice-success inline kjmhcg-notice"><p>' . esc_html__( 'Settings imported successfully.', 'kjm-headless-cms-gateway' ) . '</p></div>';
endif;
if ( isset( $_GET['import_error'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification
	echo '<div class="notice notice-error inline kjmhcg-notice"><p>' . esc_html__( 'Import failed. Please upload a valid Headless CMS Gateway JSON file.', 'kjm-headless-cms-gateway' ) . '</p></div>';
endif;
if ( isset( $_GET['reset'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification
	echo '<div class="notice notice-success inline kjmhcg-notice"><p>' . esc_html__( 'Settings have been reset to defaults.', 'kjm-headless-cms-gateway' ) . '</p></div>';
endif;
if ( isset( $_GET['settings-updated'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification
	echo '<div class="notice notice-success inline kjmhcg-notice"><p>' . esc_html__( 'Settings saved.', 'kjm-headless-cms-gateway' ) . '</p></div>';
endif;
$kjmhcg_notices = (string) ob_get_clean();

$kjmhcg_tab_intros = array(
	'general'  => __( 'Connect WordPress to your frontend and control how visitors and posts are redirected.', 'kjm-headless-cms-gateway' ),
	'content'  => __( 'Pick the frontend design and decide which categories appear on the homepage and in the menu.', 'kjm-headless-cms-gateway' ),
	'seo'      => __( 'Keep search engines focused on your frontend instead of the WordPress backend.', 'kjm-headless-cms-gateway' ),
	'features' => __( 'Switch off WordPress features your frontend does not use. Applied only while headless mode is on.', 'kjm-headless-cms-gateway' ),
	'api'      => __( 'Control which domains may call the WordPress REST and GraphQL APIs from a browser.', 'kjm-headless-cms-gateway' ),
	'webhooks' => __( 'Notify your frontend or other services when content changes.', 'kjm-headless-cms-gateway' ),
	'health'   => __( 'Check that the WordPress APIs and your frontend can reach each other.', 'kjm-headless-cms-gateway' ),
	'tools'    => __( 'Maintenance utilities: permalinks, backup and restore, and reset.', 'kjm-headless-cms-gateway' ),
);

$kjmhcg_tab_icons = array(
	'general'  => 'dashicons-admin-generic',
	'content'  => 'dashicons-layout',
	'seo'      => 'dashicons-search',
	'features' => 'dashicons-admin-plugins',
	'api'      => 'dashicons-rest-api',
	'webhooks' => 'dashicons-share-alt2',
	'health'   => 'dashicons-heart',
	'tools'    => 'dashicons-admin-tools',
);
?>

<div class="wrap kjmhcg-wrap">

	<div class="kjmhcg-topbar">
		<div class="kjmhcg-topbar__inner">
			<div class="kjmhcg-brand">
				<svg class="kjmhcg-brand__logo" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 36 36" width="44" height="44" aria-hidden="true">
					<defs><linearGradient id="kjmhcg-logo-g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#818cf8"/><stop offset="1" stop-color="#6366f1"/></linearGradient></defs>
					<rect width="36" height="36" rx="10" fill="url(#kjmhcg-logo-g)"/>
					<path d="M10 12 L18 8 L26 12 L26 24 L18 28 L10 24 Z" fill="none" stroke="#fff" stroke-width="2"/>
					<circle cx="18" cy="18" r="3" fill="#fff"/>
				</svg>
				<div class="kjmhcg-brand__text">
					<h1 class="kjmhcg-brand__title">
						<?php esc_html_e( 'Headless CMS Gateway', 'kjm-headless-cms-gateway' ); ?>
						<span class="kjmhcg-brand__version">v<?php echo esc_html( KJMHCG_VERSION ); ?></span>
					</h1>
					<p class="kjmhcg-brand__tagline"><?php esc_html_e( 'Run WordPress as a headless CMS for your modern frontend.', 'kjm-headless-cms-gateway' ); ?></p>
				</div>
			</div>
			<div class="kjmhcg-topbar__actions">
				<?php if ( $settings->is_headless() ) : ?>
					<span class="kjmhcg-pill kjmhcg-pill--on"><?php esc_html_e( 'Headless mode on', 'kjm-headless-cms-gateway' ); ?></span>
				<?php else : ?>
					<span class="kjmhcg-pill kjmhcg-pill--off"><?php esc_html_e( 'Headless mode off', 'kjm-headless-cms-gateway' ); ?></span>
				<?php endif; ?>
				<?php if ( '' !== $settings->frontend_url() ) : ?>
					<a class="button" href="<?php echo esc_url( $settings->frontend_url() ); ?>" target="_blank" rel="noopener noreferrer">
						<?php esc_html_e( 'Visit frontend', 'kjm-headless-cms-gateway' ); ?>
						<span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'kjm-headless-cms-gateway' ); ?></span>
					</a>
				<?php endif; ?>
			</div>
		</div>
		<nav class="kjmhcg-tabs" aria-label="<?php esc_attr_e( 'Settings sections', 'kjm-headless-cms-gateway' ); ?>">
			<?php foreach ( $kjmhcg_tabs as $slug => $label ) : ?>
				<a href="<?php echo esc_url( admin_url( 'options-general.php?page=kjm-headless-cms-gateway&tab=' . $slug ) ); ?>"
					class="kjmhcg-tabs__item<?php echo $active_tab === $slug ? ' is-active' : ''; ?>"
					<?php echo $active_tab === $slug ? 'aria-current="page"' : ''; ?>>
					<span class="dashicons <?php echo esc_attr( $kjmhcg_tab_icons[ $slug ] ?? 'dashicons-admin-generic' ); ?>" aria-hidden="true"></span>
					<?php echo esc_html( $label ); ?>
				</a>
			<?php endforeach; ?>
		</nav>
	</div>

	<?php // Core places admin notices after this marker; on this screen other plugins' notices are removed (see Admin::quiet_foreign_notices()). ?>
	<hr class="wp-header-end" />

	<?php
	// At-a-glance status strip.
	$kjmhcg_enabled_hooks = count(
		array_filter(
			$webhooks->get_all(),
			static function ( $hook ) {
				return ! empty( $hook['enabled'] );
			}
		)
	);
	$kjmhcg_theme_key     = $settings->site_theme();
	$kjmhcg_theme_labels  = $settings->site_themes();
	$kjmhcg_status        = array(
		array(
			'label' => __( 'Headless mode', 'kjm-headless-cms-gateway' ),
			'value' => $settings->is_headless() ? __( 'On', 'kjm-headless-cms-gateway' ) : __( 'Off', 'kjm-headless-cms-gateway' ),
			'state' => $settings->is_headless() ? 'ok' : 'off',
		),
		array(
			'label' => __( 'Frontend', 'kjm-headless-cms-gateway' ),
			'value' => '' !== $settings->frontend_url() ? (string) wp_parse_url( $settings->frontend_url(), PHP_URL_HOST ) : __( 'Not set', 'kjm-headless-cms-gateway' ),
			'state' => '' !== $settings->frontend_url() ? 'ok' : 'warn',
		),
		array(
			'label' => __( 'Maintenance', 'kjm-headless-cms-gateway' ),
			'value' => $settings->is_enabled( 'kjmhcg_maintenance_mode' ) ? __( 'On', 'kjm-headless-cms-gateway' ) : __( 'Off', 'kjm-headless-cms-gateway' ),
			'state' => $settings->is_enabled( 'kjmhcg_maintenance_mode' ) ? 'warn' : 'ok',
		),
		array(
			'label' => __( 'Webhooks', 'kjm-headless-cms-gateway' ),
			/* translators: %d: number of enabled webhooks */
			'value' => sprintf( _n( '%d active', '%d active', $kjmhcg_enabled_hooks, 'kjm-headless-cms-gateway' ), $kjmhcg_enabled_hooks ),
			'state' => $kjmhcg_enabled_hooks > 0 ? 'ok' : 'off',
		),
		array(
			'label' => __( 'WPGraphQL', 'kjm-headless-cms-gateway' ),
			'value' => function_exists( 'register_graphql_field' ) ? __( 'Active', 'kjm-headless-cms-gateway' ) : __( 'Not installed', 'kjm-headless-cms-gateway' ),
			'state' => function_exists( 'register_graphql_field' ) ? 'ok' : 'warn',
		),
		array(
			'label' => __( 'Site design', 'kjm-headless-cms-gateway' ),
			'value' => '' !== $kjmhcg_theme_key ? strtok( (string) ( $kjmhcg_theme_labels[ $kjmhcg_theme_key ] ?? $kjmhcg_theme_key ), ' ' ) : __( 'Frontend default', 'kjm-headless-cms-gateway' ),
			'state' => 'info',
		),
	);
	?>
	<div class="kjmhcg-body">
	<main class="kjmhcg-main">

		<div class="kjmhcg-notices">
			<?php echo wp_kses_post( $kjmhcg_notices ); ?>
		</div>

		<div class="kjmhcg-page-head">
			<h2 class="kjmhcg-page-head__title"><?php echo esc_html( $kjmhcg_tabs[ $active_tab ] ?? '' ); ?></h2>
			<p class="kjmhcg-page-head__desc"><?php echo esc_html( $kjmhcg_tab_intros[ $active_tab ] ?? '' ); ?></p>
		</div>


		<?php if ( 'general' === $active_tab ) : ?>
		<form method="post" action="options.php">
			<?php settings_fields( 'kjmhcg_general' ); ?>
			<section class="kjmhcg-card">
			<div class="kjmhcg-card__head">
				<span class="kjmhcg-icon kjmhcg-icon--blue" aria-hidden="true"><span class="dashicons dashicons-admin-links"></span></span>
				<div class="kjmhcg-card__heading">
					<h3 class="kjmhcg-card__title"><?php esc_html_e( 'Connection', 'kjm-headless-cms-gateway' ); ?></h3>
					<p class="kjmhcg-card__desc"><?php esc_html_e( 'Where visitors are sent and how WordPress links map to frontend pages.', 'kjm-headless-cms-gateway' ); ?></p>
				</div>
			</div>
			<table class="form-table kjmhcg-form" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Enable Headless Mode', 'kjm-headless-cms-gateway' ); ?></th>
					<td>
						<label class="kjmhcg-switch">
							<input type="checkbox" name="kjmhcg_enabled" value="1"
								<?php checked( $settings->get( 'kjmhcg_enabled' ), '1' ); ?> />
							<span class="kjmhcg-switch__track" aria-hidden="true"></span>
							<span class="kjmhcg-switch__text"><?php esc_html_e( 'Send visitors to the frontend', 'kjm-headless-cms-gateway' ); ?></span>
						</label>
						<p class="description"><?php esc_html_e( 'Redirect all frontend requests to the external frontend. API, admin, and AJAX endpoints are always preserved.', 'kjm-headless-cms-gateway' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="kjmhcg_frontend_url"><?php esc_html_e( 'Frontend URL', 'kjm-headless-cms-gateway' ); ?></label>
					</th>
					<td>
						<input type="url" id="kjmhcg_frontend_url" name="kjmhcg_frontend_url"
							value="<?php echo esc_attr( $settings->get( 'kjmhcg_frontend_url' ) ); ?>"
							class="regular-text" placeholder="https://example.com" />
						<p class="description"><?php esc_html_e( 'The URL of your Next.js, Nuxt, Astro, or other frontend. Example: https://example.com', 'kjm-headless-cms-gateway' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Preserve Slugs', 'kjm-headless-cms-gateway' ); ?></th>
					<td>
						<label class="kjmhcg-switch">
							<input type="checkbox" name="kjmhcg_preserve_slugs" value="1"
								<?php checked( $settings->get( 'kjmhcg_preserve_slugs', '1' ), '1' ); ?> />
							<span class="kjmhcg-switch__track" aria-hidden="true"></span>
							<span class="kjmhcg-switch__text"><?php esc_html_e( 'Append request path to frontend URL on redirect.', 'kjm-headless-cms-gateway' ); ?></span>
						</label>
						<p class="description"><?php esc_html_e( 'Example: /my-post on WordPress redirects to example.com/my-post', 'kjm-headless-cms-gateway' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="kjmhcg_post_path_prefix"><?php esc_html_e( 'Post Path Prefix', 'kjm-headless-cms-gateway' ); ?></label>
					</th>
					<td>
						<input type="text" id="kjmhcg_post_path_prefix" name="kjmhcg_post_path_prefix"
							value="<?php echo esc_attr( $settings->get( 'kjmhcg_post_path_prefix' ) ); ?>"
							class="regular-text" placeholder="post" />
						<p class="description"><?php esc_html_e( 'Leave blank for example.com/my-post, or enter "post" for example.com/post/my-post. Used when Preserve Slugs is on.', 'kjm-headless-cms-gateway' ); ?></p>
					</td>
				</tr>
			</table>
			</section>

			<section class="kjmhcg-card">
			<div class="kjmhcg-card__head">
				<span class="kjmhcg-icon kjmhcg-icon--violet" aria-hidden="true"><span class="dashicons dashicons-format-image"></span></span>
				<div class="kjmhcg-card__heading">
					<h3 class="kjmhcg-card__title"><?php esc_html_e( 'Images', 'kjm-headless-cms-gateway' ); ?></h3>
					<p class="kjmhcg-card__desc"><?php esc_html_e( 'How the frontend optimizes post images.', 'kjm-headless-cms-gateway' ); ?></p>
				</div>
			</div>
			<table class="form-table kjmhcg-form" role="presentation">
				<tr>
					<th scope="row">
						<label for="kjmhcg_image_strategy"><?php esc_html_e( 'Image Optimization', 'kjm-headless-cms-gateway' ); ?></label>
					</th>
					<td>
						<?php
						$current_image_strategy = $settings->image_strategy();
						$image_strategy_options = array(
							'native'      => __( 'Native (platform optimizer — default)', 'kjm-headless-cms-gateway' ),
							'sharp'       => __( 'Sharp (self-hosted, Node.js only)', 'kjm-headless-cms-gateway' ),
							'proxy'       => __( 'Free proxy (wsrv.nl)', 'kjm-headless-cms-gateway' ),
							'unoptimized' => __( 'Unoptimized (serve original files)', 'kjm-headless-cms-gateway' ),
						);
						?>
						<select id="kjmhcg_image_strategy" name="kjmhcg_image_strategy">
							<?php foreach ( $image_strategy_options as $value => $label ) : ?>
								<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $current_image_strategy, $value ); ?>>
									<?php echo esc_html( $label ); ?>
								</option>
							<?php endforeach; ?>
						</select>
						<p class="description">
							<?php esc_html_e( 'Native suits Vercel and Cloudflare. Sharp needs a Node.js server. Free proxy uses wsrv.nl. Applies on the next frontend cache refresh, with no redeploy.', 'kjm-headless-cms-gateway' ); ?>
						</p>
					</td>
				</tr>
			</table>
			</section>

			<section class="kjmhcg-card">
			<div class="kjmhcg-card__head">
				<span class="kjmhcg-icon kjmhcg-icon--amber" aria-hidden="true"><span class="dashicons dashicons-shield"></span></span>
				<div class="kjmhcg-card__heading">
					<h3 class="kjmhcg-card__title"><?php esc_html_e( 'Availability', 'kjm-headless-cms-gateway' ); ?></h3>
					<p class="kjmhcg-card__desc"><?php esc_html_e( 'Fallbacks for downtime and legacy integrations.', 'kjm-headless-cms-gateway' ); ?></p>
				</div>
			</div>
			<table class="form-table kjmhcg-form" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Maintenance Mode', 'kjm-headless-cms-gateway' ); ?></th>
					<td>
						<label class="kjmhcg-switch">
							<input type="checkbox" name="kjmhcg_maintenance_mode" value="1"
								<?php checked( $settings->get( 'kjmhcg_maintenance_mode' ), '1' ); ?> />
							<span class="kjmhcg-switch__track" aria-hidden="true"></span>
							<span class="kjmhcg-switch__text"><?php esc_html_e( 'Show maintenance page instead of redirecting.', 'kjm-headless-cms-gateway' ); ?></span>
						</label>
						<p class="description"><?php esc_html_e( 'Use when your frontend is temporarily down to avoid redirect loops.', 'kjm-headless-cms-gateway' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'XML-RPC', 'kjm-headless-cms-gateway' ); ?></th>
					<td>
						<label class="kjmhcg-switch">
							<input type="checkbox" name="kjmhcg_xmlrpc_enabled" value="1"
								<?php checked( $settings->get( 'kjmhcg_xmlrpc_enabled', '1' ), '1' ); ?> />
							<span class="kjmhcg-switch__track" aria-hidden="true"></span>
							<span class="kjmhcg-switch__text"><?php esc_html_e( 'Keep XML-RPC enabled (recommended for Jetpack / mobile apps).', 'kjm-headless-cms-gateway' ); ?></span>
						</label>
					</td>
				</tr>
			</table>
			</section>
			<?php submit_button( __( 'Save General Settings', 'kjm-headless-cms-gateway' ) ); ?>
		</form>

		<?php elseif ( 'content' === $active_tab ) : ?>
		<form method="post" action="options.php">
			<?php settings_fields( 'kjmhcg_content' ); ?>
<section class="kjmhcg-card">
			<div class="kjmhcg-card__head">
				<span class="kjmhcg-icon kjmhcg-icon--pink" aria-hidden="true"><span class="dashicons dashicons-admin-appearance"></span></span>
				<div class="kjmhcg-card__heading">
					<h3 class="kjmhcg-card__title"><?php esc_html_e( 'Site design', 'kjm-headless-cms-gateway' ); ?></h3>
					<p class="kjmhcg-card__desc"><?php esc_html_e( 'Choose the layout your frontend renders. Changes go live on the next content refresh, with no redeploy.', 'kjm-headless-cms-gateway' ); ?></p>
				</div>
			</div>
			<table class="form-table kjmhcg-form" role="presentation">
				<tr class="kjmhcg-form__wide">
					<td colspan="2">
						<?php
						$kjmhcg_current_theme = $settings->site_theme();
						$kjmhcg_previews      = $settings->site_theme_previews();
						?>
						<fieldset class="kjmhcg-theme-picker">
							<legend class="screen-reader-text"><?php esc_html_e( 'Frontend design', 'kjm-headless-cms-gateway' ); ?></legend>
							<?php foreach ( $settings->site_themes() as $theme_value => $theme_label ) : ?>
								<?php
								$kjmhcg_label_parts = explode( ' — ', $theme_label, 2 );
								$kjmhcg_field_id    = 'kjmhcg_site_theme_' . ( '' === $theme_value ? 'default' : $theme_value );
								?>
								<label class="kjmhcg-theme-card" for="<?php echo esc_attr( $kjmhcg_field_id ); ?>">
									<input type="radio" id="<?php echo esc_attr( $kjmhcg_field_id ); ?>" name="kjmhcg_site_theme"
										value="<?php echo esc_attr( $theme_value ); ?>" <?php checked( $kjmhcg_current_theme, $theme_value ); ?> />
									<span class="kjmhcg-theme-card__preview">
										<?php if ( isset( $kjmhcg_previews[ $theme_value ] ) ) : ?>
											<img src="<?php echo esc_url( $kjmhcg_previews[ $theme_value ] ); ?>" alt="" loading="lazy" width="480" height="360" />
										<?php else : ?>
											<span class="kjmhcg-theme-card__placeholder dashicons dashicons-admin-appearance" aria-hidden="true"></span>
										<?php endif; ?>
									</span>
									<span class="kjmhcg-theme-card__name"><?php echo esc_html( $kjmhcg_label_parts[0] ); ?></span>
									<?php if ( isset( $kjmhcg_label_parts[1] ) ) : ?>
										<span class="kjmhcg-theme-card__desc"><?php echo esc_html( $kjmhcg_label_parts[1] ); ?></span>
									<?php endif; ?>
								</label>
							<?php endforeach; ?>
						</fieldset>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Accent colour', 'kjm-headless-cms-gateway' ); ?></th>
					<td>
						<?php $kjmhcg_current_accent = $settings->site_accent_choice(); ?>
						<fieldset class="kjmhcg-swatches">
							<legend class="screen-reader-text"><?php esc_html_e( 'Accent colour', 'kjm-headless-cms-gateway' ); ?></legend>
							<label class="kjmhcg-swatch kjmhcg-swatch--default" title="<?php esc_attr_e( 'Design default', 'kjm-headless-cms-gateway' ); ?>">
								<input type="radio" name="kjmhcg_site_accent" value="" <?php checked( $kjmhcg_current_accent, '' ); ?> />
								<span class="kjmhcg-swatch__dot" aria-hidden="true"></span>
								<span class="screen-reader-text"><?php esc_html_e( 'Design default', 'kjm-headless-cms-gateway' ); ?></span>
							</label>
							<?php foreach ( $settings->site_accents() as $kjmhcg_accent_key => $kjmhcg_accent ) : ?>
								<label class="kjmhcg-swatch kjmhcg-swatch--<?php echo esc_attr( $kjmhcg_accent_key ); ?>" title="<?php echo esc_attr( $kjmhcg_accent['label'] ); ?>">
									<input type="radio" name="kjmhcg_site_accent" value="<?php echo esc_attr( $kjmhcg_accent_key ); ?>" <?php checked( $kjmhcg_current_accent, $kjmhcg_accent_key ); ?> />
									<span class="kjmhcg-swatch__dot" aria-hidden="true"></span>
									<span class="screen-reader-text"><?php echo esc_html( $kjmhcg_accent['label'] ); ?></span>
								</label>
							<?php endforeach; ?>
							<label class="kjmhcg-swatch kjmhcg-swatch--custom" title="<?php esc_attr_e( 'Custom colour', 'kjm-headless-cms-gateway' ); ?>">
								<input type="radio" name="kjmhcg_site_accent" value="custom" <?php checked( $kjmhcg_current_accent, 'custom' ); ?> />
								<span class="kjmhcg-swatch__dot" aria-hidden="true"></span>
								<span class="screen-reader-text"><?php esc_html_e( 'Custom colour', 'kjm-headless-cms-gateway' ); ?></span>
							</label>
						</fieldset>
						<p class="kjmhcg-custom-accent">
							<label for="kjmhcg_site_accent_custom"><?php esc_html_e( 'Custom colour', 'kjm-headless-cms-gateway' ); ?></label>
							<input type="color" id="kjmhcg_site_accent_custom" name="kjmhcg_site_accent_custom" value="<?php echo esc_attr( $settings->site_accent_custom() ? $settings->site_accent_custom() : '#2563eb' ); ?>" />
							<span class="description"><?php esc_html_e( 'Used when the rainbow circle is selected. Pick your brand colour; the frontend builds lighter and darker shades from it.', 'kjm-headless-cms-gateway' ); ?></span>
						</p>
						<p class="description"><?php esc_html_e( 'Recolours links, buttons and highlights of any design without changing its layout. The striped circle keeps the design\'s own colour.', 'kjm-headless-cms-gateway' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Light or dark', 'kjm-headless-cms-gateway' ); ?></th>
					<td>
						<?php $kjmhcg_current_mode = $settings->site_color_mode(); ?>
						<fieldset class="kjmhcg-segmented">
							<legend class="screen-reader-text"><?php esc_html_e( 'Default colour mode', 'kjm-headless-cms-gateway' ); ?></legend>
							<?php foreach ( $settings->site_color_modes() as $kjmhcg_mode_key => $kjmhcg_mode_label ) : ?>
								<label class="kjmhcg-segmented__item">
									<input type="radio" name="kjmhcg_site_color_mode" value="<?php echo esc_attr( $kjmhcg_mode_key ); ?>" <?php checked( $kjmhcg_current_mode, $kjmhcg_mode_key ); ?> />
									<span><?php echo esc_html( $kjmhcg_mode_label ); ?></span>
								</label>
							<?php endforeach; ?>
						</fieldset>
						<p class="description"><?php esc_html_e( 'How the site first opens for new visitors. Readers can still switch with the sun/moon button, and their choice is remembered.', 'kjm-headless-cms-gateway' ); ?></p>
					</td>
				</tr>
			</table>
			</section>

			<?php
			$content_categories = get_categories(
				array(
					'hide_empty' => false,
					'orderby'    => 'name',
				)
			);
			$content_slugs      = wp_list_pluck( $content_categories, 'slug' );

			/**
			 * Render a drag-to-order checkbox picker of categories, bound to a
			 * hidden field that stores the checked slugs newline-separated in the
			 * list's current order (admin.js keeps it in sync on check/drag).
			 * Checked items are listed first in their saved order, then the rest.
			 */
			$render_category_picker = function ( $field_name, $saved_value, $all_categories ) {
				$saved   = array_filter( array_map( 'trim', explode( "\n", (string) $saved_value ) ) );
				$by_slug = array();
				foreach ( $all_categories as $cat ) {
					$by_slug[ $cat->slug ] = $cat;
				}
				$ordered = array();
				foreach ( $saved as $slug ) {
					if ( isset( $by_slug[ $slug ] ) ) {
						$ordered[ $slug ] = $by_slug[ $slug ];
					}
				}
				foreach ( $all_categories as $cat ) {
					if ( ! isset( $ordered[ $cat->slug ] ) ) {
						$ordered[ $cat->slug ] = $cat;
					}
				}

				if ( empty( $ordered ) ) {
					echo '<p class="description">' . esc_html__( 'No categories found yet. Create some in Posts → Categories.', 'kjm-headless-cms-gateway' ) . '</p>';
					printf( '<input type="hidden" name="%1$s" id="%1$s" value="%2$s" />', esc_attr( $field_name ), esc_attr( $saved_value ) );
					return;
				}
				?>
				<input type="hidden" name="<?php echo esc_attr( $field_name ); ?>"
					id="<?php echo esc_attr( $field_name ); ?>"
					value="<?php echo esc_attr( $saved_value ); ?>" />
				<ul class="kjmhcg-cat-picker" data-target="<?php echo esc_attr( $field_name ); ?>">
					<?php foreach ( $ordered as $slug => $cat ) : ?>
						<li class="kjmhcg-cat-item">
							<span class="kjmhcg-cat-handle" aria-hidden="true">&#9776;</span>
							<label>
								<input type="checkbox" value="<?php echo esc_attr( $slug ); ?>" <?php checked( in_array( $slug, $saved, true ) ); ?> />
								<span class="kjmhcg-cat-name"><?php echo esc_html( $cat->name ); ?></span>
								<code class="kjmhcg-cat-slug"><?php echo esc_html( $slug ); ?></code>
							</label>
						</li>
					<?php endforeach; ?>
				</ul>
				<?php
			};
	?>
			<section class="kjmhcg-card">
			<div class="kjmhcg-card__head">
				<span class="kjmhcg-icon kjmhcg-icon--blue" aria-hidden="true"><span class="dashicons dashicons-menu-alt"></span></span>
				<div class="kjmhcg-card__heading">
					<h3 class="kjmhcg-card__title"><?php esc_html_e( 'Homepage and menu', 'kjm-headless-cms-gateway' ); ?></h3>
					<p class="kjmhcg-card__desc"><?php esc_html_e( 'Map WordPress categories to places on the frontend.', 'kjm-headless-cms-gateway' ); ?></p>
				</div>
			</div>
			<table class="form-table kjmhcg-form" role="presentation">
				<tr>
					<th scope="row">
						<label for="kjmhcg_home_category"><?php esc_html_e( 'Homepage Category', 'kjm-headless-cms-gateway' ); ?></label>
					</th>
					<td>
						<?php $current_home_category = $settings->get( 'kjmhcg_home_category' ); ?>
						<select id="kjmhcg_home_category" name="kjmhcg_home_category">
							<option value="" <?php selected( $current_home_category, '' ); ?>>
								<?php esc_html_e( '— Most recent posts (all categories) —', 'kjm-headless-cms-gateway' ); ?>
							</option>
							<?php foreach ( $content_categories as $content_category ) : ?>
								<option value="<?php echo esc_attr( $content_category->slug ); ?>" <?php selected( $current_home_category, $content_category->slug ); ?>>
									<?php echo esc_html( $content_category->name ); ?>
								</option>
							<?php endforeach; ?>
						</select>
						<p class="description"><?php esc_html_e( 'Posts in this category fill the homepage feed. If it is empty or unset, the homepage falls back to the most recent posts across all categories, so it is never blank.', 'kjm-headless-cms-gateway' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label><?php esc_html_e( 'Navigation Menu', 'kjm-headless-cms-gateway' ); ?></label>
					</th>
					<td>
						<?php
						// Parse the saved menu tokens into an ordered list, then append
						// any categories not already included (shown unchecked).
						$menu_saved        = $settings->get( 'kjmhcg_menu_items' );
						$menu_lines        = array_filter( array_map( 'trim', explode( "\n", (string) $menu_saved ) ) );
						$menu_checked      = array();
						$kjmhcg_menu_order = array();
						foreach ( $menu_lines as $menu_line ) {
							if ( 0 === strpos( $menu_line, 'category:' ) ) {
								$menu_slug                  = substr( $menu_line, strlen( 'category:' ) );
								$kjmhcg_menu_order[]        = array(
									'type' => 'category',
									'slug' => $menu_slug,
								);
								$menu_checked[ $menu_slug ] = true;
							} elseif ( 0 === strpos( $menu_line, 'link:' ) ) {
								$menu_rest = substr( $menu_line, strlen( 'link:' ) );
								$menu_pos  = strpos( $menu_rest, '|' );
								if ( false !== $menu_pos ) {
									$kjmhcg_menu_order[] = array(
										'type'  => 'link',
										'label' => substr( $menu_rest, 0, $menu_pos ),
										'url'   => substr( $menu_rest, $menu_pos + 1 ),
									);
								}
							}
						}
						$menu_by_slug = array();
						foreach ( $content_categories as $menu_cat ) {
							$menu_by_slug[ $menu_cat->slug ] = $menu_cat;
						}
						foreach ( $content_categories as $menu_cat ) {
							if ( ! isset( $menu_checked[ $menu_cat->slug ] ) ) {
								$kjmhcg_menu_order[] = array(
									'type'      => 'category',
									'slug'      => $menu_cat->slug,
									'unchecked' => true,
								);
							}
						}
						?>
						<input type="hidden" name="kjmhcg_menu_items" id="kjmhcg_menu_items" value="<?php echo esc_attr( $menu_saved ); ?>" />
						<div class="kjmhcg-menu-builder" data-target="kjmhcg_menu_items">
							<ul class="kjmhcg-cat-picker hb-menu-list">
								<?php foreach ( $kjmhcg_menu_order as $menu_item ) : ?>
									<?php if ( 'category' === $menu_item['type'] ) : ?>
										<?php $menu_cat = $menu_by_slug[ $menu_item['slug'] ] ?? null; ?>
										<?php if ( $menu_cat ) : ?>
											<li class="kjmhcg-cat-item hb-menu-item" data-type="category" data-slug="<?php echo esc_attr( $menu_cat->slug ); ?>">
												<span class="kjmhcg-cat-handle" aria-hidden="true">&#9776;</span>
												<label>
													<input type="checkbox" <?php checked( empty( $menu_item['unchecked'] ) ); ?> />
													<span class="kjmhcg-cat-name"><?php echo esc_html( $menu_cat->name ); ?></span>
													<code class="kjmhcg-cat-slug"><?php echo esc_html( $menu_cat->slug ); ?></code>
												</label>
											</li>
										<?php endif; ?>
									<?php else : ?>
										<li class="kjmhcg-cat-item hb-menu-item" data-type="link">
											<span class="kjmhcg-cat-handle" aria-hidden="true">&#9776;</span>
											<input type="text" class="hb-link-label" placeholder="<?php esc_attr_e( 'Label', 'kjm-headless-cms-gateway' ); ?>" value="<?php echo esc_attr( $menu_item['label'] ); ?>" />
											<input type="text" class="hb-link-url" placeholder="<?php esc_attr_e( '/about or https://…', 'kjm-headless-cms-gateway' ); ?>" value="<?php echo esc_attr( $menu_item['url'] ); ?>" />
											<button type="button" class="button-link hb-link-remove" aria-label="<?php esc_attr_e( 'Remove link', 'kjm-headless-cms-gateway' ); ?>">&times;</button>
										</li>
									<?php endif; ?>
								<?php endforeach; ?>
							</ul>
							<button type="button" class="button button-secondary hb-add-link">+ <?php esc_html_e( 'Add link', 'kjm-headless-cms-gateway' ); ?></button>
						</div>
						<p class="description"><?php esc_html_e( 'Check the categories to show in the nav menu, add custom links (label + URL — e.g. /about or an external site), and drag everything into the order it should appear. Leave all unchecked with no links to automatically list every category. A category with no published posts stays hidden until it has one.', 'kjm-headless-cms-gateway' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="kjmhcg_homepage_sections"><?php esc_html_e( 'Homepage Sections', 'kjm-headless-cms-gateway' ); ?></label>
					</th>
					<td>
						<?php $render_category_picker( 'kjmhcg_homepage_sections', $settings->get( 'kjmhcg_homepage_sections' ), $content_categories ); ?>
						<p class="description"><?php esc_html_e( 'Check the categories to feature as homepage sections, and drag them into order. Each becomes its own section of that category\'s latest posts, above the main "Latest" feed. Leave all unchecked to auto-pick the top categories by post count.', 'kjm-headless-cms-gateway' ); ?></p>
					</td>
				</tr>
			</table>
			</section>
			<?php submit_button( __( 'Save Content Settings', 'kjm-headless-cms-gateway' ) ); ?>
		</form>

		<?php elseif ( 'seo' === $active_tab ) : ?>
		<form method="post" action="options.php">
			<?php settings_fields( 'kjmhcg_seo' ); ?>
			<section class="kjmhcg-card">
			<div class="kjmhcg-card__head">
				<span class="kjmhcg-icon kjmhcg-icon--green" aria-hidden="true"><span class="dashicons dashicons-search"></span></span>
				<div class="kjmhcg-card__heading">
					<h3 class="kjmhcg-card__title"><?php esc_html_e( 'Search engines', 'kjm-headless-cms-gateway' ); ?></h3>
					<p class="kjmhcg-card__desc"><?php esc_html_e( 'Prevent duplicate content between WordPress and your frontend.', 'kjm-headless-cms-gateway' ); ?></p>
				</div>
			</div>
			<table class="form-table kjmhcg-form" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Add Noindex Header', 'kjm-headless-cms-gateway' ); ?></th>
					<td>
						<label class="kjmhcg-switch">
							<input type="checkbox" name="kjmhcg_noindex" value="1"
								<?php checked( $settings->get( 'kjmhcg_noindex' ), '1' ); ?> />
							<span class="kjmhcg-switch__track" aria-hidden="true"></span>
							<span class="kjmhcg-switch__text"><?php esc_html_e( 'Send X-Robots-Tag: noindex, nofollow on all WordPress responses.', 'kjm-headless-cms-gateway' ); ?></span>
						</label>
						<p class="description"><?php esc_html_e( 'Prevents search engines from indexing the WordPress backend URL, since content is served by the frontend.', 'kjm-headless-cms-gateway' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Override robots.txt', 'kjm-headless-cms-gateway' ); ?></th>
					<td>
						<label class="kjmhcg-switch">
							<input type="checkbox" name="kjmhcg_robots_txt" value="1"
								<?php checked( $settings->get( 'kjmhcg_robots_txt' ), '1' ); ?> />
							<span class="kjmhcg-switch__track" aria-hidden="true"></span>
							<span class="kjmhcg-switch__text"><?php esc_html_e( 'Replace WordPress robots.txt with "Disallow: /" and a sitemap pointer to the frontend.', 'kjm-headless-cms-gateway' ); ?></span>
						</label>
					</td>
				</tr>
			</table>
			</section>
			<?php submit_button( __( 'Save SEO Settings', 'kjm-headless-cms-gateway' ) ); ?>
		</form>

		<?php elseif ( 'features' === $active_tab ) : ?>
		<form method="post" action="options.php">
			<?php settings_fields( 'kjmhcg_features' ); ?>
<section class="kjmhcg-card">
			<div class="kjmhcg-card__head">
				<span class="kjmhcg-icon kjmhcg-icon--violet" aria-hidden="true"><span class="dashicons dashicons-admin-plugins"></span></span>
				<div class="kjmhcg-card__heading">
					<h3 class="kjmhcg-card__title"><?php esc_html_e( 'WordPress features', 'kjm-headless-cms-gateway' ); ?></h3>
					<p class="kjmhcg-card__desc"><?php esc_html_e( 'Each switch turns the feature off on the WordPress side.', 'kjm-headless-cms-gateway' ); ?></p>
				</div>
			</div>
			<table class="form-table kjmhcg-form" role="presentation">
				<?php
				$feature_options = array(
					'kjmhcg_disable_rss'             => array( __( 'RSS feeds', 'kjm-headless-cms-gateway' ), __( 'Disable /feed URLs on WordPress', 'kjm-headless-cms-gateway' ) ),
					'kjmhcg_disable_search'          => array( __( 'Search pages', 'kjm-headless-cms-gateway' ), __( 'Disable WordPress search result pages', 'kjm-headless-cms-gateway' ) ),
					'kjmhcg_disable_comments'        => array( __( 'Comments', 'kjm-headless-cms-gateway' ), __( 'Close comments and comment forms', 'kjm-headless-cms-gateway' ) ),
					'kjmhcg_disable_author_archives' => array( __( 'Author archives', 'kjm-headless-cms-gateway' ), __( 'Disable /author/ archive pages', 'kjm-headless-cms-gateway' ) ),
					'kjmhcg_disable_date_archives'   => array( __( 'Date archives', 'kjm-headless-cms-gateway' ), __( 'Disable year, month and day archives', 'kjm-headless-cms-gateway' ) ),
				);
				foreach ( $feature_options as $key => $feature ) :
					?>
				<tr>
					<th scope="row"><?php echo esc_html( $feature[0] ); ?></th>
					<td>
						<label class="kjmhcg-switch">
							<input type="checkbox" name="<?php echo esc_attr( $key ); ?>" value="1"
								<?php checked( $settings->get( $key ), '1' ); ?> />
							<span class="kjmhcg-switch__track" aria-hidden="true"></span>
							<span class="kjmhcg-switch__text"><?php echo esc_html( $feature[1] ); ?></span>
						</label>
					</td>
				</tr>
				<?php endforeach; ?>
			</table>
			</section>
			<?php submit_button( __( 'Save Feature Settings', 'kjm-headless-cms-gateway' ) ); ?>
		</form>

		<?php elseif ( 'api' === $active_tab ) : ?>
		<form method="post" action="options.php">
			<?php settings_fields( 'kjmhcg_api' ); ?>
<section class="kjmhcg-card">
			<div class="kjmhcg-card__head">
				<span class="kjmhcg-icon kjmhcg-icon--green" aria-hidden="true"><span class="dashicons dashicons-lock"></span></span>
				<div class="kjmhcg-card__heading">
					<h3 class="kjmhcg-card__title"><?php esc_html_e( 'CORS', 'kjm-headless-cms-gateway' ); ?></h3>
					<p class="kjmhcg-card__desc"><?php esc_html_e( 'Browsers only allow API calls from the domains listed here.', 'kjm-headless-cms-gateway' ); ?></p>
				</div>
			</div>
			<table class="form-table kjmhcg-form" role="presentation">
				<tr>
					<th scope="row">
						<label for="kjmhcg_allowed_origins"><?php esc_html_e( 'Allowed Origins', 'kjm-headless-cms-gateway' ); ?></label>
					</th>
					<td>
						<textarea id="kjmhcg_allowed_origins" name="kjmhcg_allowed_origins"
							rows="6" class="large-text code"
							placeholder="https://example.com&#10;https://app.example.com"><?php echo esc_textarea( $settings->get( 'kjmhcg_allowed_origins' ) ); ?></textarea>
						<p class="description"><?php esc_html_e( 'One URL per line. These domains will receive Access-Control-Allow-Origin headers. Enter * on its own line to allow all origins (not recommended for production).', 'kjm-headless-cms-gateway' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Headers sent', 'kjm-headless-cms-gateway' ); ?></th>
					<td>
			<div class="kjmhcg-info-box">
				<strong><?php esc_html_e( 'Headers sent for allowed origins:', 'kjm-headless-cms-gateway' ); ?></strong>
				<pre>Access-Control-Allow-Origin: &lt;origin&gt;
Access-Control-Allow-Credentials: true
Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS
Access-Control-Allow-Headers: Authorization, Content-Type, X-WP-Nonce, X-Requested-With</pre>
			</div>
					</td>
				</tr>
			</table>
			</section>
			<?php submit_button( __( 'Save CORS Settings', 'kjm-headless-cms-gateway' ) ); ?>
		</form>

		<?php elseif ( 'webhooks' === $active_tab ) : ?>
		<section class="kjmhcg-card kjmhcg-card--padded">
			<?php include KJMHCG_PLUGIN_DIR . 'templates/webhooks-tab.php'; ?>
		</section>

		<?php elseif ( 'health' === $active_tab ) : ?>
		<section class="kjmhcg-card kjmhcg-card--padded kjmhcg-health">
			<p><?php esc_html_e( 'Health checks verify that WordPress API endpoints and your frontend are reachable. Results are cached for 5 minutes.', 'kjm-headless-cms-gateway' ); ?></p>
			<p>
				<button type="button" id="kjmhcg-run-check" class="button button-primary">
					<?php esc_html_e( 'Run Check', 'kjm-headless-cms-gateway' ); ?>
				</button>
				<button type="button" id="kjmhcg-clear-cache" class="button button-secondary">
					<?php esc_html_e( 'Clear Cache', 'kjm-headless-cms-gateway' ); ?>
				</button>
			</p>
			<div id="kjmhcg-health-results">
				<?php
				$results = $health->get_cached_results();
				include KJMHCG_PLUGIN_DIR . 'templates/health-widget.php';
				?>
			</div>
		</section>

		<?php elseif ( 'tools' === $active_tab ) : ?>
		<div class="kjmhcg-tools">

			<div class="kjmhcg-tool-card">
				<h3><?php esc_html_e( 'Test Frontend', 'kjm-headless-cms-gateway' ); ?></h3>
				<p><?php esc_html_e( 'Open your configured frontend URL in a new tab.', 'kjm-headless-cms-gateway' ); ?></p>
				<?php $frontend_url = $settings->frontend_url(); ?>
				<?php if ( $frontend_url ) : ?>
					<a href="<?php echo esc_url( $frontend_url ); ?>" target="_blank" rel="noopener noreferrer" class="button button-secondary">
						<?php esc_html_e( 'Open Frontend', 'kjm-headless-cms-gateway' ); ?>
					</a>
				<?php else : ?>
					<p class="description"><?php esc_html_e( 'No frontend URL configured.', 'kjm-headless-cms-gateway' ); ?></p>
				<?php endif; ?>
			</div>

			<div class="kjmhcg-tool-card">
				<h3><?php esc_html_e( 'Flush Permalinks', 'kjm-headless-cms-gateway' ); ?></h3>
				<p><?php esc_html_e( 'Regenerate WordPress rewrite rules. Run after changing settings.', 'kjm-headless-cms-gateway' ); ?></p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="kjmhcg_flush_permalinks" />
					<?php wp_nonce_field( 'kjmhcg_tools_nonce' ); ?>
					<?php submit_button( __( 'Flush Permalinks', 'kjm-headless-cms-gateway' ), 'secondary', 'submit', false ); ?>
				</form>
			</div>

			<div class="kjmhcg-tool-card">
				<h3><?php esc_html_e( 'Export Settings', 'kjm-headless-cms-gateway' ); ?></h3>
				<p><?php esc_html_e( 'Download all plugin settings as a JSON file.', 'kjm-headless-cms-gateway' ); ?></p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="kjmhcg_export_settings" />
					<?php wp_nonce_field( 'kjmhcg_tools_nonce' ); ?>
					<?php submit_button( __( 'Export Settings', 'kjm-headless-cms-gateway' ), 'secondary', 'submit', false ); ?>
				</form>
			</div>

			<div class="kjmhcg-tool-card">
				<h3><?php esc_html_e( 'Import Settings', 'kjm-headless-cms-gateway' ); ?></h3>
				<p><?php esc_html_e( 'Upload a Headless CMS Gateway JSON settings file to restore settings.', 'kjm-headless-cms-gateway' ); ?></p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
					<input type="hidden" name="action" value="kjmhcg_import_settings" />
					<?php wp_nonce_field( 'kjmhcg_tools_nonce' ); ?>
					<input type="file" name="kjmhcg_import_file" accept=".json,application/json" class="kjmhcg-file-input" />
					<?php submit_button( __( 'Import Settings', 'kjm-headless-cms-gateway' ), 'secondary', 'submit', false ); ?>
				</form>
			</div>

			<div class="kjmhcg-tool-card kjmhcg-tool-card--danger">
				<h3><?php esc_html_e( 'Reset Settings', 'kjm-headless-cms-gateway' ); ?></h3>
				<p><?php esc_html_e( 'Restore all Headless CMS Gateway settings to their factory defaults. This cannot be undone.', 'kjm-headless-cms-gateway' ); ?></p>
				<?php if ( isset( $_GET['reset_error'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
					<p class="kjmhcg-status--fail"><?php esc_html_e( 'Incorrect password. Settings were not reset.', 'kjm-headless-cms-gateway' ); ?></p>
				<?php endif; ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="kjmhcg-reset-form">
					<input type="hidden" name="action" value="kjmhcg_reset_settings" />
					<?php wp_nonce_field( 'kjmhcg_tools_nonce' ); ?>
					<input type="hidden" name="kjmhcg_reset_password" id="kjmhcg-reset-password-hidden" value="" />
					<button type="button" class="button button-link-delete" id="kjmhcg-reset-open">
						<?php esc_html_e( 'Reset Settings', 'kjm-headless-cms-gateway' ); ?>
					</button>
				</form>
			</div>

			<div id="kjmhcg-reset-modal-overlay" class="kjmhcg-modal-overlay" hidden>
				<div class="kjmhcg-modal" role="dialog" aria-modal="true" aria-labelledby="kjmhcg-reset-modal-title">
					<h3 id="kjmhcg-reset-modal-title"><?php esc_html_e( 'Confirm Reset', 'kjm-headless-cms-gateway' ); ?></h3>
					<p><?php esc_html_e( 'This will restore all Headless CMS Gateway settings — including every configured webhook — to their factory defaults. This cannot be undone.', 'kjm-headless-cms-gateway' ); ?></p>
					<label for="kjmhcg-reset-password"><?php esc_html_e( 'Enter your account password to confirm:', 'kjm-headless-cms-gateway' ); ?></label>
					<input type="password" id="kjmhcg-reset-password" class="regular-text" autocomplete="current-password" />
					<p class="kjmhcg-status--fail" id="kjmhcg-reset-modal-error" hidden>
						<?php esc_html_e( 'Please enter your password.', 'kjm-headless-cms-gateway' ); ?>
					</p>
					<p class="kjmhcg-modal-actions">
						<button type="button" class="button button-secondary" id="kjmhcg-reset-cancel"><?php esc_html_e( 'Cancel', 'kjm-headless-cms-gateway' ); ?></button>
						<button type="button" class="button button-primary kjmhcg-modal-danger" id="kjmhcg-reset-confirm"><?php esc_html_e( 'Reset Settings', 'kjm-headless-cms-gateway' ); ?></button>
					</p>
				</div>
			</div>

		</div>
		<?php endif; ?>

	</main><!-- .kjmhcg-main -->

	<aside class="kjmhcg-aside" aria-label="<?php esc_attr_e( 'Status and help', 'kjm-headless-cms-gateway' ); ?>">
		<section class="kjmhcg-card kjmhcg-card--compact">
			<div class="kjmhcg-card__head">
				<h2 class="kjmhcg-card__title"><?php esc_html_e( 'Status', 'kjm-headless-cms-gateway' ); ?></h2>
			</div>
			<ul class="kjmhcg-statuslist">
				<?php foreach ( $kjmhcg_status as $kjmhcg_item ) : ?>
					<li class="kjmhcg-statuslist__row">
						<span class="kjmhcg-dot kjmhcg-dot--<?php echo esc_attr( $kjmhcg_item['state'] ); ?>" aria-hidden="true"></span>
						<span class="kjmhcg-statuslist__label"><?php echo esc_html( $kjmhcg_item['label'] ); ?></span>
						<span class="kjmhcg-statuslist__value"><?php echo esc_html( $kjmhcg_item['value'] ); ?></span>
					</li>
				<?php endforeach; ?>
			</ul>
			<div class="kjmhcg-card__foot">
				<a href="<?php echo esc_url( admin_url( 'options-general.php?page=kjm-headless-cms-gateway&tab=health' ) ); ?>"><?php esc_html_e( 'Run a health check', 'kjm-headless-cms-gateway' ); ?> &rarr;</a>
			</div>
		</section>

		<section class="kjmhcg-card kjmhcg-card--compact">
			<div class="kjmhcg-card__head">
				<h2 class="kjmhcg-card__title"><?php esc_html_e( 'Quick setup', 'kjm-headless-cms-gateway' ); ?></h2>
			</div>
			<ol class="kjmhcg-steps">
				<li><?php esc_html_e( 'Enter your frontend URL on the General tab.', 'kjm-headless-cms-gateway' ); ?></li>
				<li><?php esc_html_e( 'Add the frontend domain under API & CORS.', 'kjm-headless-cms-gateway' ); ?></li>
				<li><?php esc_html_e( 'Add a revalidation webhook so updates go live instantly.', 'kjm-headless-cms-gateway' ); ?></li>
				<li><?php esc_html_e( 'Turn on headless mode and run a health check.', 'kjm-headless-cms-gateway' ); ?></li>
			</ol>
			<div class="kjmhcg-card__foot">
				<a href="https://wordpress.org/support/plugin/kjm-headless-cms-gateway/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Get support', 'kjm-headless-cms-gateway' ); ?> &rarr;</a>
			</div>
		</section>
	</aside>
	</div><!-- .kjmhcg-body -->

	<div class="kjmhcg-footer">
		<p>
			<?php
			printf(
				/* translators: 1: plugin name, 2: author link */
				esc_html__( '%1$s — crafted by %2$s', 'kjm-headless-cms-gateway' ),
				'<strong>KJM Headless CMS Gateway</strong>',
				'<a href="https://github.com/kwekujasper" target="_blank" rel="noopener noreferrer">Kweku Jasper Media</a>'
			);
			?>
		</p>
	</div>

</div><!-- .kjmhcg-wrap -->
