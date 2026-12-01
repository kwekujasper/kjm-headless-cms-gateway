<?php
/**
 * Health checker — verifies that API endpoints and the frontend are reachable.
 *
 * @package KJMHCG
 */

namespace KJMHCG;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Health
 *
 * Runs connection checks and exposes results via an admin dashboard widget
 * and a REST endpoint at /wp-json/kjmhcg/v1/health.
 */
class Health {

	/** Cache key for transient storage of health results. */
	private const CACHE_KEY = 'kjmhcg_health_cache';

	/** Cache duration in seconds. */
	private const CACHE_TTL = 300;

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
		add_action( 'wp_dashboard_setup', array( $this, 'register_dashboard_widget' ) );
		add_action( 'rest_api_init', array( $this, 'register_rest_route' ) );
		add_action( 'wp_ajax_kjmhcg_health_check', array( $this, 'ajax_health_check' ) );
		add_action( 'wp_ajax_kjmhcg_clear_health_cache', array( $this, 'ajax_clear_cache' ) );
	}

	/**
	 * Register the admin dashboard widget.
	 */
	public function register_dashboard_widget(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		wp_add_dashboard_widget(
			'kjmhcg_health_widget',
			__( 'Headless CMS Gateway Status', 'kjm-headless-cms-gateway' ),
			array( $this, 'render_dashboard_widget' )
		);
	}

	/**
	 * Render the dashboard widget HTML.
	 */
	public function render_dashboard_widget(): void {
		$results = $this->get_cached_results();
		include KJMHCG_PLUGIN_DIR . 'templates/health-widget.php';
	}

	/**
	 * Register REST endpoint for health status.
	 */
	public function register_rest_route(): void {
		register_rest_route(
			'kjmhcg/v1',
			'/health',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'rest_health_check' ),
				'permission_callback' => array( $this, 'rest_permission' ),
			)
		);
	}

	/**
	 * Permission callback — require manage_options.
	 */
	public function rest_permission(): bool {
		return current_user_can( 'manage_options' );
	}

	/**
	 * REST handler — return live health results.
	 *
	 * @return \WP_REST_Response
	 */
	public function rest_health_check(): \WP_REST_Response {
		$results = $this->run_checks( true );
		return rest_ensure_response( $results );
	}

	/**
	 * AJAX handler for the admin UI "Run Check" button.
	 */
	public function ajax_health_check(): void {
		check_ajax_referer( 'kjmhcg_health_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( __( 'Permission denied.', 'kjm-headless-cms-gateway' ) );
		}

		wp_send_json_success( $this->run_checks( true ) );
	}

	/**
	 * AJAX handler to clear health check cache.
	 */
	public function ajax_clear_cache(): void {
		check_ajax_referer( 'kjmhcg_health_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( __( 'Permission denied.', 'kjm-headless-cms-gateway' ) );
		}

		delete_transient( self::CACHE_KEY );
		wp_send_json_success( __( 'Cache cleared.', 'kjm-headless-cms-gateway' ) );
	}

	/**
	 * Return cached health results, running checks if cache is cold.
	 *
	 * @return array<string, mixed>
	 */
	public function get_cached_results(): array {
		$cached = get_transient( self::CACHE_KEY );
		if ( false !== $cached ) {
			return $cached;
		}
		return $this->run_checks();
	}

	/**
	 * Execute all health checks and optionally refresh the cache.
	 *
	 * @param bool $refresh_cache Whether to force a cache refresh.
	 * @return array<string, mixed>
	 */
	public function run_checks( bool $refresh_cache = false ): array {
		$results = array(
			'wp_api'     => $this->check_wp_api(),
			'graphql'    => $this->check_graphql(),
			'frontend'   => $this->check_frontend(),
			'cors'       => $this->check_cors(),
			'plugin'     => $this->check_plugin_status(),
			'checked_at' => current_time( 'mysql' ),
		);

		if ( $refresh_cache || false === get_transient( self::CACHE_KEY ) ) {
			set_transient( self::CACHE_KEY, $results, self::CACHE_TTL );
		}

		return $results;
	}

	// -------------------------------------------------------------------------
	// Individual checks
	// -------------------------------------------------------------------------

	/**
	 * Health check: wp api.
	 */
	private function check_wp_api(): array {
		$url      = rest_url( '/' );
		$response = wp_remote_get(
			$url,
			array(
				'timeout'   => 5,
				'sslverify' => apply_filters( 'kjmhcg_health_sslverify', true, $url ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $this->result( false, $response->get_error_message() );
		}

		$code = wp_remote_retrieve_response_code( $response );
		return $this->result( $code >= 200 && $code < 300, "HTTP {$code}" );
	}

	/**
	 * Health check: graphql.
	 */
	private function check_graphql(): array {
		if ( ! function_exists( 'graphql' ) ) {
			return $this->result( false, __( 'WPGraphQL plugin not active.', 'kjm-headless-cms-gateway' ) );
		}

		$url      = home_url( '/graphql' );
		$response = wp_remote_post(
			$url,
			array(
				'timeout'   => 5,
				'sslverify' => apply_filters( 'kjmhcg_health_sslverify', true, $url ),
				'headers'   => array( 'Content-Type' => 'application/json' ),
				'body'      => wp_json_encode( array( 'query' => '{ __typename }' ) ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $this->result( false, $response->get_error_message() );
		}

		$code = wp_remote_retrieve_response_code( $response );
		return $this->result( $code >= 200 && $code < 300, "HTTP {$code}" );
	}

	/**
	 * Health check: frontend.
	 */
	private function check_frontend(): array {
		$frontend_url = $this->settings->frontend_url();

		if ( empty( $frontend_url ) ) {
			return $this->result( false, __( 'No frontend URL configured.', 'kjm-headless-cms-gateway' ) );
		}

		$response = wp_remote_get(
			$frontend_url,
			array(
				'timeout'   => 8,
				'sslverify' => apply_filters( 'kjmhcg_health_sslverify', true, $frontend_url ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $this->result( false, $response->get_error_message() );
		}

		$code = wp_remote_retrieve_response_code( $response );
		return $this->result( $code >= 200 && $code < 400, "HTTP {$code}" );
	}

	/**
	 * Health check: cors.
	 */
	private function check_cors(): array {
		$origins = $this->settings->allowed_origins();
		if ( empty( $origins ) ) {
			return $this->result( null, __( 'No origins configured.', 'kjm-headless-cms-gateway' ) );
		}
		return $this->result(
			true,
			sprintf(
			/* translators: %d: number of allowed origins */
				_n( '%d origin configured.', '%d origins configured.', count( $origins ), 'kjm-headless-cms-gateway' ),
				count( $origins )
			)
		);
	}

	/**
	 * Health check: plugin status.
	 */
	private function check_plugin_status(): array {
		return $this->result(
			true,
			sprintf(
				/* translators: %s: plugin version */
				__( 'Headless CMS Gateway v%s active.', 'kjm-headless-cms-gateway' ),
				KJMHCG_VERSION
			)
		);
	}

	/**
	 * Build a standardized result array.
	 *
	 * @param bool|null $ok     True = pass, false = fail, null = informational.
	 * @param string    $detail Human-readable detail string.
	 * @return array{ok: bool|null, detail: string}
	 */
	private function result( bool|null $ok, string $detail ): array {
		return array(
			'ok'     => $ok,
			'detail' => $detail,
		);
	}
}
