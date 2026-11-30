<?php
/**
 * Unit tests for KJMHCG\Settings.
 *
 * Run with: vendor/bin/phpunit tests/
 *
 * @package KJMHCG
 */

use KJMHCG\Settings;

class Test_Settings extends WP_UnitTestCase {

	private Settings $settings;

	public function set_up(): void {
		parent::set_up();
		$this->settings = new Settings();
	}

	public function tear_down(): void {
		delete_option( 'kjmhcg_enabled' );
		delete_option( 'kjmhcg_frontend_url' );
		delete_option( 'kjmhcg_allowed_origins' );
		parent::tear_down();
	}

	public function test_is_headless_returns_false_by_default(): void {
		$this->assertFalse( $this->settings->is_headless() );
	}

	public function test_is_headless_returns_true_when_enabled(): void {
		update_option( 'kjmhcg_enabled', '1' );
		$this->assertTrue( $this->settings->is_headless() );
	}

	public function test_frontend_url_returns_empty_by_default(): void {
		$this->assertSame( '', $this->settings->frontend_url() );
	}

	public function test_frontend_url_returns_configured_url(): void {
		update_option( 'kjmhcg_frontend_url', 'https://plus233.com' );
		$this->assertSame( 'https://plus233.com', $this->settings->frontend_url() );
	}

	public function test_allowed_origins_returns_empty_array_by_default(): void {
		$this->assertSame( [], $this->settings->allowed_origins() );
	}

	public function test_allowed_origins_parses_newline_separated_list(): void {
		update_option( 'kjmhcg_allowed_origins', "https://plus233.com\nhttps://app.plus233.com" );
		$origins = $this->settings->allowed_origins();
		$this->assertCount( 2, $origins );
		$this->assertContains( 'https://plus233.com', $origins );
		$this->assertContains( 'https://app.plus233.com', $origins );
	}

	public function test_sanitize_origins_strips_whitespace(): void {
		$result = $this->settings->sanitize_origins( "  https://plus233.com  \n  https://app.plus233.com  \n" );
		$lines  = explode( "\n", $result );
		$this->assertCount( 2, array_filter( $lines ) );
	}

	public function test_is_enabled_false_for_zero_value(): void {
		update_option( 'kjmhcg_disable_rss', '0' );
		$this->assertFalse( $this->settings->is_enabled( 'kjmhcg_disable_rss' ) );
	}

	public function test_is_enabled_true_for_one_value(): void {
		update_option( 'kjmhcg_disable_rss', '1' );
		$this->assertTrue( $this->settings->is_enabled( 'kjmhcg_disable_rss' ) );
	}

	public function test_checkbox_sanitizer_only_returns_0_or_1(): void {
		$this->assertSame( '1', $this->settings->sanitize_checkbox( '1' ) );
		$this->assertSame( '0', $this->settings->sanitize_checkbox( null ) );
		$this->assertSame( '0', $this->settings->sanitize_checkbox( '<script>' ) );
	}

	public function test_path_prefix_is_slugified_per_segment(): void {
		$this->assertSame( 'news/post-items', $this->settings->sanitize_path_prefix( '/News/Post Items/' ) );
	}

	public function test_frontend_url_rejects_non_http_schemes(): void {
		$this->assertSame( '', $this->settings->sanitize_frontend_url( 'javascript:alert(1)' ) );
		$this->assertSame( 'https://example.com', $this->settings->sanitize_frontend_url( 'https://example.com/' ) );
	}

	public function test_site_theme_must_be_a_known_key(): void {
		$this->assertSame( 'editorial', $this->settings->sanitize_site_theme( 'editorial' ) );
		$this->assertSame( '', $this->settings->sanitize_site_theme( 'not-a-theme' ) );
	}

	public function test_import_values_use_per_option_sanitizers(): void {
		$this->assertSame( 'https://example.com', $this->settings->sanitize_value( 'kjmhcg_frontend_url', 'https://example.com/' ) );
		$this->assertSame( '0', $this->settings->sanitize_value( 'kjmhcg_enabled', 'yes please' ) );
		$this->assertNull( $this->settings->sanitize_value( 'kjmhcg_enabled', array( '1' ) ) );
		$this->assertNull( $this->settings->sanitize_value( 'not_a_plugin_option', '1' ) );
	}
}
