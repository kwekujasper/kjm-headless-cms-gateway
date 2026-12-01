<?php
/**
 * Exposes select Headless CMS Gateway settings over WPGraphQL so the frontend can
 * read them at request time instead of needing a duplicated, manually
 * synced config value.
 *
 * @package KJMHCG
 */

namespace KJMHCG;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Graphql
 */
class Graphql {

	/**
	 * Constructor.
	 *
	 * @param \Settings $settings Plugin settings accessor.
	 */
	public function __construct( private Settings $settings ) {}

	/**
	 * Register WordPress hooks.
	 */
	public function register_hooks(): void {
		add_action( 'graphql_register_types', array( $this, 'register_fields' ) );
	}

	/**
	 * Adds a postPathPrefix field to the GeneralSettings GraphQL type.
	 * No-ops if WPGraphQL isn't active.
	 */
	public function register_fields(): void {
		if ( ! function_exists( 'register_graphql_field' ) ) {
			return;
		}

		register_graphql_field(
			'GeneralSettings',
			'postPathPrefix',
			array(
				'type'        => 'String',
				'description' => __( 'Path segment Headless CMS Gateway prepends to single-post redirects (e.g. "post"), or empty for root-level post URLs.', 'kjm-headless-cms-gateway' ),
				'resolve'     => fn() => $this->settings->post_path_prefix(),
			)
		);

		register_graphql_field(
			'GeneralSettings',
			'imageStrategy',
			array(
				'type'        => 'String',
				'description' => __( 'Frontend image optimization strategy: "native", "sharp" (self-hosted Node.js resizer), "proxy" (wsrv.nl), or "unoptimized".', 'kjm-headless-cms-gateway' ),
				'resolve'     => fn() => $this->settings->image_strategy(),
			)
		);

		register_graphql_field(
			'GeneralSettings',
			'homeCategory',
			array(
				'type'        => 'String',
				'description' => __( 'Category slug whose posts fill the frontend homepage feed, or empty to use the frontend default / most-recent posts.', 'kjm-headless-cms-gateway' ),
				'resolve'     => fn() => $this->settings->home_category(),
			)
		);

		register_graphql_field(
			'GeneralSettings',
			'menuItems',
			array(
				'type'        => 'String',
				'description' => __( 'Newline-separated, ordered nav-menu tokens for the frontend, or empty to auto-list all categories. Each line is "category:<slug>" or "link:<label>|<url>". The frontend splits on newlines and parses each token.', 'kjm-headless-cms-gateway' ),
				'resolve'     => fn() => $this->settings->menu_items(),
			)
		);

		register_graphql_field(
			'GeneralSettings',
			'homepageSections',
			array(
				'type'        => 'String',
				'description' => __( 'Newline-separated, ordered category slugs the frontend homepage renders as their own sections, or empty for none. The frontend splits on newlines.', 'kjm-headless-cms-gateway' ),
				'resolve'     => fn() => $this->settings->homepage_sections(),
			)
		);

		register_graphql_field(
			'GeneralSettings',
			'siteTheme',
			array(
				'type'        => 'String',
				'description' => __( 'Frontend design key chosen in the Content tab (e.g. "editorial"), or empty to let the frontend use its own default.', 'kjm-headless-cms-gateway' ),
				'resolve'     => fn() => $this->settings->site_theme(),
			)
		);

		register_graphql_field(
			'GeneralSettings',
			'siteAccent',
			array(
				'type'        => 'String',
				'description' => __( 'Accent colour chosen in the Content tab: a Tailwind palette name such as "rose", a "#rrggbb" custom colour, or empty for the design default.', 'kjm-headless-cms-gateway' ),
				'resolve'     => fn() => $this->settings->site_accent(),
			)
		);

		register_graphql_field(
			'GeneralSettings',
			'siteColorMode',
			array(
				'type'        => 'String',
				'description' => __( 'Default colour mode chosen in the Content tab ("system", "light" or "dark"), or empty for the design default.', 'kjm-headless-cms-gateway' ),
				'resolve'     => fn() => $this->settings->site_color_mode(),
			)
		);
	}
}
