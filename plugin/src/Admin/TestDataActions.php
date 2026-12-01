<?php

namespace Rotary\Grants\Admin;

use Rotary\Grants\Services\SettingsService;
use Rotary\Grants\Services\TestDataService;

defined( 'ABSPATH' ) || exit;

/**
 * POST handlers for the "Testing and go-live" section of Settings:
 * delete all test data, and mark the site live. Administrator only
 * (manage_options), checked here and again in the services.
 */
class TestDataActions {

    public const NONCE_ACTION = 'grants_test_data';
    public const NONCE_FIELD  = 'grants_test_data_nonce';

    public function register(): void {
        add_action( 'admin_post_grants_test_reset', [ $this, 'handle_reset' ] );
        add_action( 'admin_post_grants_go_live', [ $this, 'handle_go_live' ] );
    }

    public function handle_reset(): void {
        $this->guard();
        $result = ( new TestDataService() )->reset( sanitize_text_field( wp_unslash( $_POST['confirmation'] ?? '' ) ) );
        $this->finish( $result, 'test_reset' );
    }

    public function handle_go_live(): void {
        $this->guard();
        $confirmed = ( $_POST['confirm_live'] ?? '' ) === '1';
        $result    = $confirmed
            ? ( new SettingsService() )->mark_live()
            : new \WP_Error( 'confirmation', __( 'Tick the box to confirm the site is going live.', 'rotary-grants' ) );
        $this->finish( $result, 'went_live' );
    }

    private function guard(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Access denied.', 'rotary-grants' ), 403 );
        }
        check_admin_referer( self::NONCE_ACTION, self::NONCE_FIELD );
    }

    private function finish( mixed $result, string $notice ): never {
        if ( is_wp_error( $result ) ) {
            set_transient( self::error_key(), $result->get_error_message(), 300 );
            $notice = 'test_error';
        }
        wp_safe_redirect( add_query_arg( [ 'page' => 'grants-settings', 'grants_notice' => $notice ], admin_url( 'admin.php' ) ) . '#grants-testing' );
        exit;
    }

    public static function take_error(): string {
        $value = get_transient( self::error_key() );
        delete_transient( self::error_key() );
        return is_string( $value ) ? $value : '';
    }

    private static function error_key(): string {
        return 'grants_test_data_error_' . get_current_user_id();
    }
}
