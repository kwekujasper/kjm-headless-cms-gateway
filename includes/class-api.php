<?php
/**
 * Handles optional WordPress feature disabling (RSS, search, comments, archives).
 *
 * @package KJMHCG
 */

namespace KJMHCG;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Api
 *
 * Controls which WordPress features are active when in headless mode.
 */
class Api {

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
		if ( ! $this->settings->is_headless() ) {
			return;
		}

		if ( $this->settings->is_enabled( 'kjmhcg_disable_rss' ) ) {
			add_action( 'do_feed', array( $this, 'disable_feed' ), 1 );
			add_action( 'do_feed_rdf', array( $this, 'disable_feed' ), 1 );
			add_action( 'do_feed_rss', array( $this, 'disable_feed' ), 1 );
			add_action( 'do_feed_rss2', array( $this, 'disable_feed' ), 1 );
			add_action( 'do_feed_atom', array( $this, 'disable_feed' ), 1 );
			add_action( 'do_feed_rss2_comments', array( $this, 'disable_feed' ), 1 );
			add_action( 'do_feed_atom_comments', array( $this, 'disable_feed' ), 1 );
			remove_action( 'wp_head', 'feed_links', 2 );
			remove_action( 'wp_head', 'feed_links_extra', 3 );
		}

		if ( $this->settings->is_enabled( 'kjmhcg_disable_search' ) ) {
			add_action( 'parse_query', array( $this, 'disable_search' ) );
			add_filter( 'get_search_form', '__return_empty_string' );
		}

		if ( $this->settings->is_enabled( 'kjmhcg_disable_comments' ) ) {
			add_filter( 'comments_open', '__return_false', 20 );
			add_filter( 'pings_open', '__return_false', 20 );
			add_filter( 'comments_array', '__return_empty_array', 10 );
			add_action( 'admin_menu', array( $this, 'remove_comments_menu' ) );
			add_action( 'init', array( $this, 'disable_comments_post_types' ) );
			add_action( 'admin_init', array( $this, 'redirect_comments_admin' ) );
			remove_action( 'wp_head', 'wp_generator' );
		}

		if ( $this->settings->is_enabled( 'kjmhcg_disable_author_archives' ) ) {
			add_action( 'template_redirect', array( $this, 'disable_author_archive' ), 2 );
		}

		if ( $this->settings->is_enabled( 'kjmhcg_disable_date_archives' ) ) {
			add_action( 'template_redirect', array( $this, 'disable_date_archive' ), 2 );
		}
	}

	/**
	 * Output a 403 when a feed is requested.
	 */
	public function disable_feed(): void {
		wp_die(
			esc_html__( 'Feed not available. Please visit our website.', 'kjm-headless-cms-gateway' ),
			esc_html__( 'Feed Disabled', 'kjm-headless-cms-gateway' ),
			array( 'response' => 403 )
		);
	}

	/**
	 * Return 404 on frontend search requests.
	 *
	 * @param \WP_Query $query Query.
	 */
	public function disable_search( \WP_Query $query ): void {
		if ( $query->is_search() && ! is_admin() ) {
			$query->set_404();
			status_header( 404 );
		}
	}

	/**
	 * Remove Comments menu from WP Admin.
	 */
	public function remove_comments_menu(): void {
		remove_menu_page( 'edit-comments.php' );
	}

	/**
	 * Remove comment support from all registered post types.
	 */
	public function disable_comments_post_types(): void {
		foreach ( get_post_types() as $post_type ) {
			if ( post_type_supports( $post_type, 'comments' ) ) {
				remove_post_type_support( $post_type, 'comments' );
				remove_post_type_support( $post_type, 'trackbacks' );
			}
		}
	}

	/**
	 * Redirect any comment-related admin pages.
	 */
	public function redirect_comments_admin(): void {
		global $pagenow;
		if ( 'edit-comments.php' === $pagenow ) {
			wp_safe_redirect( admin_url() );
			exit;
		}
	}

	/**
	 * Send 404 on author archive requests.
	 */
	public function disable_author_archive(): void {
		if ( is_author() ) {
			global $wp_query;
			$wp_query->set_404();
			status_header( 404 );
			nocache_headers();
			include get_query_template( '404' );
			exit;
		}
	}

	/**
	 * Send 404 on date archive requests.
	 */
	public function disable_date_archive(): void {
		if ( is_date() ) {
			global $wp_query;
			$wp_query->set_404();
			status_header( 404 );
			nocache_headers();
			include get_query_template( '404' );
			exit;
		}
	}
}
