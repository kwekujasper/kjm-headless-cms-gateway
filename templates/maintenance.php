<?php
/**
 * Maintenance page shown while headless mode has no frontend URL or
 * maintenance mode is on. Styles: assets/css/maintenance.css, registered in
 * Redirects::show_maintenance().
 *
 * @package KJMHCG
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<!DOCTYPE html>
<html lang="<?php echo esc_attr( get_bloginfo( 'language' ) ); ?>">
<head>
	<meta charset="UTF-8" />
	<meta name="viewport" content="width=device-width, initial-scale=1" />
	<meta name="robots" content="noindex, nofollow" />
	<title><?php esc_html_e( 'Site Temporarily Unavailable', 'kjm-headless-cms-gateway' ); ?></title>
	<?php wp_print_styles( 'kjmhcg-maintenance' ); ?>
</head>
<body>
	<div class="maintenance-card">
		<span class="maintenance-icon" aria-hidden="true">⚡</span>
		<h1><?php esc_html_e( 'Frontend Temporarily Unavailable', 'kjm-headless-cms-gateway' ); ?></h1>
		<p><?php esc_html_e( 'We\'re making improvements to bring you a better experience. We\'ll be back online very soon.', 'kjm-headless-cms-gateway' ); ?></p>
		<p><?php esc_html_e( 'Thank you for your patience.', 'kjm-headless-cms-gateway' ); ?></p>
		<span class="badge">KJM Headless CMS Gateway</span>
	</div>
</body>
</html>
