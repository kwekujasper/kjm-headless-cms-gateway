<?php
/**
 * Settings accessor — thin wrapper around WordPress Options API.
 *
 * @package KJMHCG
 */

namespace KJMHCG;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Settings
 */
class Settings {

	/** Allowed values for the kjmhcg_image_strategy option. */
	private const IMAGE_STRATEGIES = array( 'native', 'sharp', 'proxy', 'unoptimized' );

	/**
	 * Get a typed option value with a fallback default.
	 *
	 * @param string $key      Option key.
	 * @param mixed  $fallback Fallback when option is not set.
	 * @return mixed
	 */
	public function get( string $key, mixed $fallback = '' ): mixed {
		return get_option( $key, $fallback );
	}

	/**
	 * Convenience: return true when an option is the string '1'.
	 *
	 * @param string $key Option key.
	 */
	public function is_enabled( string $key ): bool {
		return '1' === (string) $this->get( $key, '0' );
	}

	/**
	 * Return the sanitized frontend URL, or empty string.
	 */
	public function frontend_url(): string {
		return (string) $this->get( 'kjmhcg_frontend_url', '' );
	}

	/**
	 * Return the configured path prefix for single-post redirects
	 * (e.g. "post" so a post redirects to /post/my-slug/), with slashes
	 * trimmed. Empty string means posts redirect to the frontend root:
	 * /my-slug/.
	 */
	public function post_path_prefix(): string {
		return trim( (string) $this->get( 'kjmhcg_post_path_prefix', '' ), '/' );
	}

	/**
	 * Return the frontend's image optimization strategy: 'native' (the
	 * hosting platform's own optimizer — default), 'sharp' (frontend's
	 * self-hosted Node.js resizer), 'proxy' (wsrv.nl free image proxy), or
	 * 'unoptimized' (serve original files untouched). Re-validates against
	 * the same whitelist on read, in case the option was ever written
	 * directly via update_option() bypassing the sanitize callback.
	 */
	public function image_strategy(): string {
		$value = (string) $this->get( 'kjmhcg_image_strategy', 'native' );
		return in_array( $value, self::IMAGE_STRATEGIES, true ) ? $value : 'native';
	}

	/**
	 * Whether headless mode is currently active.
	 */
	public function is_headless(): bool {
		return $this->is_enabled( 'kjmhcg_enabled' );
	}

	/**
	 * Return allowed CORS origins as an array of trimmed strings.
	 *
	 * @return string[]
	 */
	public function allowed_origins(): array {
		$raw = (string) $this->get( 'kjmhcg_allowed_origins', '' );
		if ( '' === $raw ) {
			return array();
		}
		return array_filter( array_map( 'trim', explode( "\n", $raw ) ) );
	}

	/**
	 * Return the category slug whose posts fill the frontend homepage feed,
	 * or empty string when unset. Empty tells the frontend to fall back to
	 * its own default (and ultimately to the most recent posts across all
	 * categories), so the homepage is never blank if the category is renamed
	 * or removed in WordPress.
	 */
	public function home_category(): string {
		return sanitize_title( (string) $this->get( 'kjmhcg_home_category', '' ) );
	}

	/**
	 * Return the ordered nav-menu items as a newline-separated token string
	 * (empty = the frontend auto-lists every category, its default). Each line
	 * is either `category:<slug>` (label resolved from the category on the
	 * frontend) or `link:<label>|<url>` (a custom link). Stored and returned
	 * raw; the frontend splits on newlines and parses each token. A category
	 * whose slug no longer exists / has no posts is dropped by the frontend.
	 */
	public function menu_items(): string {
		return (string) $this->get( 'kjmhcg_menu_items', '' );
	}

	/**
	 * Return the ordered category slugs the frontend homepage should render as
	 * their own sections (each showing a handful of that category's latest
	 * posts), as a newline-separated string. Empty = the frontend shows no
	 * per-category sections (just its featured + latest feed). Same storage
	 * shape as menu_items().
	 */
	public function homepage_sections(): string {
		$raw   = (string) $this->get( 'kjmhcg_homepage_sections', '' );
		$slugs = array_filter( array_map( 'sanitize_title', array_map( 'trim', explode( "\n", $raw ) ) ) );
		return implode( "\n", $slugs );
	}

	/**
	 * Register settings with WordPress Settings API (called once on init).
	 */
	public function register_hooks(): void {
		add_action( 'admin_init', array( $this, 'register_settings' ) );
	}

	/**
	 * Option schema: every scalar plugin option, the settings group (admin
	 * tab) it belongs to, its sanitize callback and default.
	 *
	 * The same schema drives register_setting(), the JSON import (so an
	 * imported value goes through exactly the same per-option sanitizer as a
	 * value saved from the settings page), export, and reset.
	 *
	 * @return array<string, array{group: string, sanitize: callable, default: string}>
	 */
	public function schema(): array {
		$bool = array( $this, 'sanitize_checkbox' );

		return array(
			// General tab.
			'kjmhcg_enabled'                 => array(
				'group'    => 'kjmhcg_general',
				'sanitize' => $bool,
				'default'  => '0',
			),
			'kjmhcg_frontend_url'            => array(
				'group'    => 'kjmhcg_general',
				'sanitize' => array( $this, 'sanitize_frontend_url' ),
				'default'  => '',
			),
			'kjmhcg_image_strategy'          => array(
				'group'    => 'kjmhcg_general',
				'sanitize' => array( $this, 'sanitize_image_strategy' ),
				'default'  => 'native',
			),
			'kjmhcg_preserve_slugs'          => array(
				'group'    => 'kjmhcg_general',
				'sanitize' => $bool,
				'default'  => '1',
			),
			'kjmhcg_post_path_prefix'        => array(
				'group'    => 'kjmhcg_general',
				'sanitize' => array( $this, 'sanitize_path_prefix' ),
				'default'  => '',
			),
			'kjmhcg_maintenance_mode'        => array(
				'group'    => 'kjmhcg_general',
				'sanitize' => $bool,
				'default'  => '0',
			),
			'kjmhcg_xmlrpc_enabled'          => array(
				'group'    => 'kjmhcg_general',
				'sanitize' => $bool,
				'default'  => '1',
			),
			// SEO tab.
			'kjmhcg_noindex'                 => array(
				'group'    => 'kjmhcg_seo',
				'sanitize' => $bool,
				'default'  => '0',
			),
			'kjmhcg_robots_txt'              => array(
				'group'    => 'kjmhcg_seo',
				'sanitize' => $bool,
				'default'  => '0',
			),
			// Features tab.
			'kjmhcg_disable_rss'             => array(
				'group'    => 'kjmhcg_features',
				'sanitize' => $bool,
				'default'  => '0',
			),
			'kjmhcg_disable_search'          => array(
				'group'    => 'kjmhcg_features',
				'sanitize' => $bool,
				'default'  => '0',
			),
			'kjmhcg_disable_comments'        => array(
				'group'    => 'kjmhcg_features',
				'sanitize' => $bool,
				'default'  => '0',
			),
			'kjmhcg_disable_author_archives' => array(
				'group'    => 'kjmhcg_features',
				'sanitize' => $bool,
				'default'  => '0',
			),
			'kjmhcg_disable_date_archives'   => array(
				'group'    => 'kjmhcg_features',
				'sanitize' => $bool,
				'default'  => '0',
			),
			// API tab.
			'kjmhcg_allowed_origins'         => array(
				'group'    => 'kjmhcg_api',
				'sanitize' => array( $this, 'sanitize_origins' ),
				'default'  => '',
			),
			// Content tab.
			'kjmhcg_site_theme'              => array(
				'group'    => 'kjmhcg_content',
				'sanitize' => array( $this, 'sanitize_site_theme' ),
				'default'  => '',
			),
			'kjmhcg_site_accent'             => array(
				'group'    => 'kjmhcg_content',
				'sanitize' => array( $this, 'sanitize_site_accent' ),
				'default'  => '',
			),
			'kjmhcg_site_accent_custom'      => array(
				'group'    => 'kjmhcg_content',
				'sanitize' => array( $this, 'sanitize_site_accent_custom' ),
				'default'  => '',
			),
			'kjmhcg_site_color_mode'         => array(
				'group'    => 'kjmhcg_content',
				'sanitize' => array( $this, 'sanitize_site_color_mode' ),
				'default'  => '',
			),
			'kjmhcg_home_category'           => array(
				'group'    => 'kjmhcg_content',
				'sanitize' => array( $this, 'sanitize_slug' ),
				'default'  => '',
			),
			'kjmhcg_menu_items'              => array(
				'group'    => 'kjmhcg_content',
				'sanitize' => array( $this, 'sanitize_menu_items' ),
				'default'  => '',
			),
			'kjmhcg_homepage_sections'       => array(
				'group'    => 'kjmhcg_content',
				'sanitize' => array( $this, 'sanitize_menu_categories' ),
				'default'  => '',
			),
		);
	}

	/**
	 * Keys of every scalar option in the schema.
	 *
	 * @return string[]
	 */
	public function option_keys(): array {
		return array_keys( $this->schema() );
	}

	/**
	 * Sanitize a single option value with its registered sanitizer.
	 * Returns null for unknown keys or non-scalar values so callers can skip
	 * them (used by the JSON import).
	 *
	 * @param string $key   Option key.
	 * @param mixed  $value Raw value.
	 * @return string|null
	 */
	public function sanitize_value( string $key, mixed $value ): ?string {
		$schema = $this->schema();
		if ( ! isset( $schema[ $key ] ) || ! ( is_scalar( $value ) || null === $value ) ) {
			return null;
		}
		return (string) call_user_func( $schema[ $key ]['sanitize'], null === $value ? null : (string) $value );
	}

	/**
	 * Register all plugin options via Settings API.
	 *
	 * Each admin tab is a separate <form> that only submits its own fields.
	 * WordPress's options.php processes every option registered under a
	 * group on every save of that group — including with a null value for
	 * fields absent from the submitted form — so options are split into one
	 * group per tab, and every sanitizer tolerates null.
	 */
	public function register_settings(): void {
		foreach ( $this->schema() as $key => $def ) {
			register_setting(
				$def['group'],
				$key,
				array(
					'type'              => 'string',
					'sanitize_callback' => $def['sanitize'],
					'default'           => $def['default'],
					'show_in_rest'      => false,
				)
			);
		}
	}

	/**
	 * Frontend design choices for the Site design picker. Keys are the values
	 * sent to the frontend; an empty key means "let the frontend decide".
	 * Developers can change the list for their own frontend with the
	 * `kjmhcg_site_themes` filter.
	 *
	 * @return array<string, string> value => label
	 */
	public function site_themes(): array {
		$themes = array(
			''               => __( 'Frontend default (set by the frontend)', 'kjm-headless-cms-gateway' ),
			'jasper-default' => __( 'Jasper Default — original cards layout', 'kjm-headless-cms-gateway' ),
			'editorial'      => __( 'Editorial — newspaper front page', 'kjm-headless-cms-gateway' ),
			'minimal'        => __( 'Minimal — single reading column', 'kjm-headless-cms-gateway' ),
			'magazine'       => __( 'Magazine — big photo hero', 'kjm-headless-cms-gateway' ),
			'newsroom'       => __( 'Newsroom — dense news portal', 'kjm-headless-cms-gateway' ),
			'grid'           => __( 'Grid — even card grid', 'kjm-headless-cms-gateway' ),
			'tech'           => __( 'Tech — monospace headlines', 'kjm-headless-cms-gateway' ),
			'lifestyle'      => __( 'Lifestyle — warm, image-led', 'kjm-headless-cms-gateway' ),
			'spotlight'      => __( 'Spotlight — giant headline, trending list', 'kjm-headless-cms-gateway' ),
			'blogger'        => __( 'Blogger — classic blog with sidebar', 'kjm-headless-cms-gateway' ),
			'mosaic'         => __( 'Mosaic — bento photo tiles', 'kjm-headless-cms-gateway' ),
			'midnight'       => __( 'Midnight — dark-first mosaic', 'kjm-headless-cms-gateway' ),
			'sports'         => __( 'Sports — fast news portal, red', 'kjm-headless-cms-gateway' ),
			'business'       => __( 'Business — sidebar, emerald, serif', 'kjm-headless-cms-gateway' ),
			'wellness'       => __( 'Wellness — calm spotlight, teal', 'kjm-headless-cms-gateway' ),
			'world'          => __( 'World News — 3-column front page', 'kjm-headless-cms-gateway' ),
			'daily'          => __( 'The Daily — classic newspaper', 'kjm-headless-cms-gateway' ),
			'pulse'          => __( 'Pulse — modern news portal', 'kjm-headless-cms-gateway' ),
			'journal'        => __( 'Journal — long-form reading', 'kjm-headless-cms-gateway' ),
			'chronicle'      => __( 'Chronicle — literary magazine', 'kjm-headless-cms-gateway' ),
			'essay'          => __( 'Essay — personal writing blog', 'kjm-headless-cms-gateway' ),
			'travel'         => __( 'Travel — big photo tiles', 'kjm-headless-cms-gateway' ),
			'food'           => __( 'Food & Recipes — overlay cards', 'kjm-headless-cms-gateway' ),
			'entertainment'  => __( 'Entertainment — bold showbiz', 'kjm-headless-cms-gateway' ),
			'gaming'         => __( 'Gaming — dark, lime, monospace', 'kjm-headless-cms-gateway' ),
			'faith'          => __( 'Faith — calm sidebar blog', 'kjm-headless-cms-gateway' ),
			'education'      => __( 'Education — friendly card grid', 'kjm-headless-cms-gateway' ),
			'broadcast'      => __( 'Broadcast — 24-hour news network, red', 'kjm-headless-cms-gateway' ),
			'network'        => __( 'Network — TV-news front page, navy', 'kjm-headless-cms-gateway' ),
			'bulletin'       => __( 'Bulletin — public-service news, black and red', 'kjm-headless-cms-gateway' ),
			'metro'          => __( 'Metro — local and city news, green', 'kjm-headless-cms-gateway' ),
			'continent'      => __( 'Continent — regional news portal, amber', 'kjm-headless-cms-gateway' ),
			'wire'           => __( 'Wire — news-agency feed, lightest', 'kjm-headless-cms-gateway' ),
			'capital'        => __( 'Capital — politics and finance wire', 'kjm-headless-cms-gateway' ),
			'headline'       => __( 'Headline — tabloid-style news, rose', 'kjm-headless-cms-gateway' ),
			'nightdesk'      => __( 'Night Desk — dark news channel', 'kjm-headless-cms-gateway' ),
			'global'         => __( 'Global — international news, serif', 'kjm-headless-cms-gateway' ),
			'dispatch'       => __( 'Dispatch — correspondent news feed', 'kjm-headless-cms-gateway' ),
		);

		/**
		 * Filters the frontend design choices offered in the Content tab.
		 *
		 * @param array<string, string> $themes Map of value => label.
		 */
		$filtered = apply_filters( 'kjmhcg_site_themes', $themes );
		return is_array( $filtered ) ? $filtered : $themes;
	}

	/**
	 * Preview image URL for each design in site_themes(), shown as a picture
	 * in the Site design picker. Designs without an image show a text card.
	 * Developers adding their own designs can supply images with the
	 * `kjmhcg_site_theme_previews` filter.
	 *
	 * @return array<string, string> value => image URL
	 */
	public function site_theme_previews(): array {
		$previews = array();
		foreach ( array_keys( $this->site_themes() ) as $key ) {
			if ( '' !== $key && file_exists( KJMHCG_PLUGIN_DIR . 'assets/images/themes/' . $key . '.jpg' ) ) {
				$previews[ $key ] = KJMHCG_PLUGIN_URL . 'assets/images/themes/' . $key . '.jpg';
			}
		}

		/**
		 * Filters the preview images shown in the Site design picker.
		 *
		 * @param array<string, string> $previews Map of design value => image URL.
		 */
		$filtered = apply_filters( 'kjmhcg_site_theme_previews', $previews );
		return is_array( $filtered ) ? $filtered : $previews;
	}

	/**
	 * Return the chosen frontend design key, or empty string for the
	 * frontend's own default.
	 */
	public function site_theme(): string {
		return $this->sanitize_site_theme( (string) $this->get( 'kjmhcg_site_theme', '' ) );
	}

	/**
	 * Accent colours offered in the Content tab. Keys are Tailwind palette
	 * names the frontend understands; '' keeps the design's own colour.
	 *
	 * @return array<string, array{label:string, hex:string}>
	 */
	public function site_accents(): array {
		$accents = array(
			'blue'    => array( __( 'Blue', 'kjm-headless-cms-gateway' ), '#2563eb' ),
			'indigo'  => array( __( 'Indigo', 'kjm-headless-cms-gateway' ), '#4f46e5' ),
			'violet'  => array( __( 'Violet', 'kjm-headless-cms-gateway' ), '#7c3aed' ),
			'purple'  => array( __( 'Purple', 'kjm-headless-cms-gateway' ), '#9333ea' ),
			'fuchsia' => array( __( 'Fuchsia', 'kjm-headless-cms-gateway' ), '#c026d3' ),
			'pink'    => array( __( 'Pink', 'kjm-headless-cms-gateway' ), '#db2777' ),
			'rose'    => array( __( 'Rose', 'kjm-headless-cms-gateway' ), '#e11d48' ),
			'red'     => array( __( 'Red', 'kjm-headless-cms-gateway' ), '#dc2626' ),
			'orange'  => array( __( 'Orange', 'kjm-headless-cms-gateway' ), '#ea580c' ),
			'amber'   => array( __( 'Amber', 'kjm-headless-cms-gateway' ), '#d97706' ),
			'lime'    => array( __( 'Lime', 'kjm-headless-cms-gateway' ), '#65a30d' ),
			'green'   => array( __( 'Green', 'kjm-headless-cms-gateway' ), '#16a34a' ),
			'emerald' => array( __( 'Emerald', 'kjm-headless-cms-gateway' ), '#059669' ),
			'teal'    => array( __( 'Teal', 'kjm-headless-cms-gateway' ), '#0d9488' ),
			'cyan'    => array( __( 'Cyan', 'kjm-headless-cms-gateway' ), '#0891b2' ),
			'sky'     => array( __( 'Sky', 'kjm-headless-cms-gateway' ), '#0284c7' ),
		);
		$out     = array();
		foreach ( $accents as $key => $pair ) {
			$out[ $key ] = array(
				'label' => $pair[0],
				'hex'   => $pair[1],
			);
		}
		return $out;
	}

	/**
	 * Default colour modes ('' = the design's own default, usually the
	 * reader's system setting).
	 *
	 * @return array<string, string> value => label
	 */
	public function site_color_modes(): array {
		return array(
			''       => __( 'Design default', 'kjm-headless-cms-gateway' ),
			'system' => __( 'Follow reader\'s device', 'kjm-headless-cms-gateway' ),
			'light'  => __( 'Light', 'kjm-headless-cms-gateway' ),
			'dark'   => __( 'Dark', 'kjm-headless-cms-gateway' ),
		);
	}

	/**
	 * Return the chosen accent colour for the frontend: a palette key
	 * (e.g. "rose"), a "#rrggbb" hex when "Custom" is picked, or '' for the
	 * design's own colour.
	 */
	public function site_accent(): string {
		$key = $this->sanitize_site_accent( (string) $this->get( 'kjmhcg_site_accent', '' ) );
		if ( 'custom' === $key ) {
			return $this->site_accent_custom();
		}
		return $key;
	}

	/**
	 * Return the accent key exactly as saved (including "custom"), for the
	 * settings screen.
	 */
	public function site_accent_choice(): string {
		return $this->sanitize_site_accent( (string) $this->get( 'kjmhcg_site_accent', '' ) );
	}

	/**
	 * Return the custom accent colour as "#rrggbb", or '' when unset.
	 */
	public function site_accent_custom(): string {
		return $this->sanitize_site_accent_custom( (string) $this->get( 'kjmhcg_site_accent_custom', '' ) );
	}

	/**
	 * Return the chosen default colour mode, or '' for the design's own.
	 */
	public function site_color_mode(): string {
		return $this->sanitize_site_color_mode( (string) $this->get( 'kjmhcg_site_color_mode', '' ) );
	}

	/**
	 * Sanitize the accent colour to a known key, "custom", or '' (design default).
	 *
	 * @param string|null $value Raw value.
	 * @return string
	 */
	public function sanitize_site_accent( ?string $value ): string {
		$value = sanitize_key( (string) $value );
		if ( 'custom' === $value ) {
			return $value;
		}
		return array_key_exists( $value, $this->site_accents() ) ? $value : '';
	}

	/**
	 * Sanitize the custom accent colour to a 6-digit "#rrggbb" hex, or ''.
	 *
	 * @param string|null $value Raw value from the colour picker.
	 * @return string
	 */
	public function sanitize_site_accent_custom( ?string $value ): string {
		$hex = sanitize_hex_color( trim( (string) $value ) );
		if ( ! is_string( $hex ) || 7 !== strlen( $hex ) ) {
			return '';
		}
		return strtolower( $hex );
	}

	/**
	 * Sanitize the default colour mode to a known key ('' = design default).
	 *
	 * @param string|null $value Raw value.
	 * @return string
	 */
	public function sanitize_site_color_mode( ?string $value ): string {
		$value = sanitize_key( (string) $value );
		return array_key_exists( $value, $this->site_color_modes() ) ? $value : '';
	}

	/**
	 * Sanitize a checkbox/toggle to the strings '1' or '0'.
	 *
	 * @param mixed $value Raw value (null when the box is unchecked or absent).
	 * @return string
	 */
	public function sanitize_checkbox( mixed $value ): string {
		return in_array( $value, array( '1', 1, true, 'on', 'yes', 'true' ), true ) ? '1' : '0';
	}

	/**
	 * Sanitize the frontend URL: an absolute http(s) URL or empty.
	 *
	 * @param string|null $value Raw value.
	 * @return string
	 */
	public function sanitize_frontend_url( ?string $value ): string {
		$url = esc_url_raw( trim( (string) $value ), array( 'http', 'https' ) );
		return wp_http_validate_url( $url ) ? untrailingslashit( $url ) : '';
	}

	/**
	 * Sanitize the single-post path prefix to one or more URL slugs joined by
	 * "/" (e.g. "post" or "news/post"), with no leading/trailing slash.
	 *
	 * @param string|null $value Raw value.
	 * @return string
	 */
	public function sanitize_path_prefix( ?string $value ): string {
		$parts = array_filter( array_map( 'sanitize_title', explode( '/', (string) $value ) ) );
		return implode( '/', $parts );
	}

	/**
	 * Sanitize a single category slug.
	 *
	 * @param string|null $value Raw value.
	 * @return string
	 */
	public function sanitize_slug( ?string $value ): string {
		return sanitize_title( (string) $value );
	}

	/**
	 * Sanitize the Site design choice to a known key ('' = frontend default).
	 *
	 * @param string|null $value Raw value.
	 * @return string
	 */
	public function sanitize_site_theme( ?string $value ): string {
		$value = sanitize_key( (string) $value );
		return array_key_exists( $value, $this->site_themes() ) ? $value : '';
	}

	/**
	 * Sanitize a newline-separated list of URLs.
	 *
	 * Each line must be an absolute http(s) URL (an origin such as
	 * https://example.com) or a lone "*" (allow any origin, which
	 * Cors::send_cors_headers() handles); anything else is dropped.
	 * Tolerates null (see register_settings()).
	 *
	 * @param string|null $value Raw textarea input.
	 * @return string
	 */
	public function sanitize_origins( ?string $value ): string {
		$clean = array();
		foreach ( array_filter( array_map( 'trim', explode( "\n", (string) $value ) ) ) as $line ) {
			if ( '*' === $line ) {
				$clean[] = '*';
				continue;
			}
			$url = untrailingslashit( esc_url_raw( $line, array( 'http', 'https' ) ) );
			if ( '' !== $url && wp_http_validate_url( $url ) ) {
				$clean[] = $url;
			}
		}
		return implode( "\n", array_unique( $clean ) );
	}

	/**
	 * Sanitize the image strategy setting to one of the known values,
	 * falling back to 'native' for anything unrecognized (e.g. a tampered
	 * POST body) or absent (a save from a tab that doesn't include this
	 * field).
	 *
	 * @param string|null $value Option value.
	 */
	public function sanitize_image_strategy( ?string $value ): string {
		$value = sanitize_key( (string) $value );
		return in_array( $value, self::IMAGE_STRATEGIES, true ) ? $value : 'native';
	}

	/**
	 * Sanitize the newline-separated menu-category slug list.
	 *
	 * Like sanitize_origins(), this runs on every save of the Content group —
	 * including with a null value for a field absent from the submitted form —
	 * so it must tolerate null/empty input. Each line is normalized to a
	 * category slug via sanitize_title(); blank lines are dropped.
	 *
	 * @param string|null $value Raw textarea input.
	 * @return string
	 */
	public function sanitize_menu_categories( ?string $value ): string {
		$lines = array_filter( array_map( 'trim', explode( "\n", (string) $value ) ) );
		$slugs = array_filter( array_map( 'sanitize_title', $lines ) );
		return implode( "\n", $slugs );
	}

	/**
	 * Sanitize the ordered nav-menu token list. One item per line, each either
	 * `category:<slug>` or `link:<label>|<url>`. Category slugs run through
	 * sanitize_title; link labels are text-sanitized with the `|` delimiter
	 * stripped so it can't corrupt parsing, and URLs through esc_url_raw
	 * (relative paths like /about are preserved). Anything malformed is
	 * dropped. Tolerates null/empty (runs on every save of the Content group).
	 *
	 * @param string|null $value Raw newline token list from the hidden field.
	 * @return string
	 */
	public function sanitize_menu_items( ?string $value ): string {
		$out = array();
		foreach ( array_map( 'trim', explode( "\n", (string) $value ) ) as $line ) {
			if ( '' === $line ) {
				continue;
			}
			if ( 0 === strpos( $line, 'category:' ) ) {
				$slug = sanitize_title( substr( $line, strlen( 'category:' ) ) );
				if ( '' !== $slug ) {
					$out[] = 'category:' . $slug;
				}
			} elseif ( 0 === strpos( $line, 'link:' ) ) {
				$rest = substr( $line, strlen( 'link:' ) );
				$pos  = strpos( $rest, '|' );
				if ( false === $pos ) {
					continue;
				}
				$label = str_replace( '|', '', sanitize_text_field( substr( $rest, 0, $pos ) ) );
				$url   = esc_url_raw( trim( substr( $rest, $pos + 1 ) ) );
				if ( '' !== $label && '' !== $url ) {
					$out[] = 'link:' . $label . '|' . $url;
				}
			}
		}
		return implode( "\n", $out );
	}
}
