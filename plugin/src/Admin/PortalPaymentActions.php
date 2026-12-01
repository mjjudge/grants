<?php

namespace Rotary\Grants\Admin;

use Rotary\Grants\Public\CommitteePortal;
use Rotary\Grants\Services\PaymentService;

defined( 'ABSPATH' ) || exit;

/**
 * Recording (and correcting) payments from the committee page, for the
 * treasurer. Same rules as the back office — PaymentService enforces the
 * grants_pay capability, conditions, the outstanding limit and the
 * idempotency key; this class only checks, verifies the nonce, delegates and
 * redirects back to the award's payment page on the committee page.
 *
 *   POST admin-post.php action=grants_portal_payment_record | grants_portal_payment_reverse
 */
class PortalPaymentActions {

    public function register(): void {
        add_action( 'admin_post_grants_portal_payment_record', [ $this, 'handle_record' ] );
        add_action( 'admin_post_grants_portal_payment_reverse', [ $this, 'handle_reverse' ] );
    }

    public function handle_record(): void {
        $this->guard();
        $award_id = absint( $_POST['award_id'] ?? 0 );
        $input    = [
            'amount'      => $this->text( 'amount' ),
            'paid_on'     => $this->text( 'paid_on' ),
            'method'      => sanitize_key( wp_unslash( $_POST['method'] ?? '' ) ),
            'method_note' => $this->text( 'method_note' ),
            'reference'   => $this->text( 'reference' ),
            'note'        => $this->text( 'note' ),
        ];
        $key    = $this->text( 'command_key' );
        $result = ( new PaymentService() )->record_payment( $award_id, $input, $key );
        $this->finish( $award_id, $result, $input + [ 'command_key' => $key ], is_array( $result ) && $result['replayed'] ? 'already_recorded' : 'paid' );
    }

    public function handle_reverse(): void {
        $this->guard();
        $award_id = absint( $_POST['award_id'] ?? 0 );
        $payment  = ( new PaymentService() )->find( absint( $_POST['payment_id'] ?? 0 ) );
        if ( ! $payment || (int) $payment->award_id !== $award_id ) {
            $this->finish( $award_id, new \WP_Error( 'mismatch', __( 'That payment does not belong to this award.', 'rotary-grants' ) ), [], '' );
        }
        $result = ( new PaymentService() )->record_reversal( (int) $payment->id, [
            'amount'          => $this->text( 'amount' ),
            'paid_on'         => $this->text( 'paid_on' ),
            'reason'          => $this->text( 'reason' ),
            'refund_received' => ( $_POST['refund_received'] ?? '' ) === '1',
        ], $this->text( 'command_key' ) );
        $this->finish( $award_id, $result, [], is_array( $result ) && $result['replayed'] ? 'already_recorded' : 'reversed' );
    }

    /**
     * The last failed attempt for this award (error message + what was typed),
     * so the page can show it again. Read once.
     *
     * @return array{0:string, 1:array<string,string>}
     */
    public static function take_state( int $award_id ): array {
        $state = get_transient( self::state_key( $award_id ) );
        delete_transient( self::state_key( $award_id ) );
        return is_array( $state ) ? [ (string) ( $state['error'] ?? '' ), (array) ( $state['values'] ?? [] ) ] : [ '', [] ];
    }

    // -------------------------------------------------------------------------

    private function guard(): void {
        if ( ! current_user_can( 'grants_pay' ) ) {
            wp_die( esc_html__( 'Access denied.', 'rotary-grants' ), 403 );
        }
        check_admin_referer( CommitteeActions::NONCE_ACTION, CommitteeActions::NONCE_FIELD );
    }

    private function text( string $key ): string {
        $v = wp_unslash( $_POST[ $key ] ?? '' );
        return is_string( $v ) ? sanitize_textarea_field( $v ) : '';
    }

    /** @param array<string,string> $values */
    private function finish( int $award_id, mixed $result, array $values, string $notice ): never {
        if ( is_wp_error( $result ) ) {
            set_transient( self::state_key( $award_id ), [ 'error' => implode( ' ', $result->get_error_messages() ), 'values' => $values ], 600 );
            $notice = 'error';
        }
        $portal = CommitteePortal::url();
        $url    = $portal
            ? add_query_arg( [ 'view' => 'pay', 'award' => $award_id, 'grants_notice' => $notice ], $portal )
            : add_query_arg( [ 'page' => 'grants-payments', 'action' => 'award', 'id' => $award_id, 'grants_notice' => $notice ], admin_url( 'admin.php' ) );
        wp_safe_redirect( $url );
        exit;
    }

    private static function state_key( int $award_id ): string {
        return 'grants_portal_pay_' . get_current_user_id() . '_' . $award_id;
    }
}
