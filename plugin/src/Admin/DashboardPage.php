<?php

namespace Rotary\Grants\Admin;

defined( 'ABSPATH' ) || exit;

use Rotary\Grants\Services\ApplicationService;
use Rotary\Grants\Services\ApplicationStatus;
use Rotary\Grants\Services\AwardService;
use Rotary\Grants\Services\NotificationService;
use Rotary\Grants\Services\PaymentService;
use Rotary\Grants\Services\RoundService;
use Rotary\Grants\Services\RoundStatus;
use Rotary\Grants\Services\SettingsService;

/**
 * Rotary Grants landing page — "what needs attention": unfinished setup,
 * current rounds, applications still being worked on, and awards not yet
 * fully paid. Read-only; every figure links to the screen that acts on it.
 */
class DashboardPage {

    public function render(): void {
        if ( ! current_user_can( 'grants_access' ) ) {
            wp_die( esc_html__( 'Access denied.', 'rotary-grants' ), 403 );
        }

        $settings        = new SettingsService();
        $help_email_set  = $settings->help_email() !== '';
        $recipient_count = count( $settings->notification_recipients() );
        $privacy_set     = $settings->get( SettingsService::PRIVACY_NOTICE_URL ) !== '';
        $setup_complete  = $help_email_set && $recipient_count > 0 && $privacy_set;
        $can_settings    = current_user_can( 'grants_manage_settings' );
        $settings_url    = add_query_arg( 'page', 'grants-settings', admin_url( 'admin.php' ) );
        $mail_counts     = ( new NotificationService() )->counts();
        $mail_paused     = $settings->notifications_paused();
        $mail_url        = add_query_arg( 'page', 'grants-notifications', admin_url( 'admin.php' ) );
        $is_live         = $settings->is_live();
        $testing_url     = current_user_can( 'manage_options' ) ? add_query_arg( 'page', 'grants-settings', admin_url( 'admin.php' ) ) . '#grants-testing' : '';

        // Current rounds: open (any phase) and closed (decisions may still be under way).
        $round_service = new RoundService();
        $app_service   = new ApplicationService();
        $rounds        = [];
        $draft_count   = 0;
        foreach ( $round_service->all() as $round ) {
            if ( $round->status === RoundStatus::DRAFT ) {
                $draft_count++;
                continue;
            }
            if ( ! in_array( $round->status, [ RoundStatus::OPEN, RoundStatus::CLOSED ], true ) ) {
                continue;
            }
            $rounds[] = [
                'round'      => $round,
                'phase'      => $round_service->phase( $round ),
                'app_count'  => count( $app_service->list( (int) $round->id ) ),
            ];
        }
        $rounds_url   = add_query_arg( 'page', 'grants-rounds', admin_url( 'admin.php' ) );
        $add_round_url = current_user_can( 'grants_manage_rounds' ) ? add_query_arg( 'page', 'grants-rounds-add', admin_url( 'admin.php' ) ) : '';

        // Applications the committee is still working on, by status.
        $app_total  = 0;
        $app_counts = array_fill_keys( [ ApplicationStatus::RECEIVED, ApplicationStatus::UNDER_REVIEW, ApplicationStatus::MORE_INFO_REQUESTED ], 0 );
        foreach ( $app_service->list() as $application ) {
            $app_total++;
            if ( isset( $app_counts[ $application->status ] ) && $application->duplicate_of_id === null ) {
                $app_counts[ $application->status ]++;
            }
        }
        $applications_url = add_query_arg( 'page', 'grants-applications', admin_url( 'admin.php' ) );

        // Approved awards not yet fully paid. Payment progress is derived from the ledger, never stored.
        $payment_service  = new PaymentService();
        $unpaid_count     = 0;
        $part_paid_count  = 0;
        $outstanding      = 0;
        $approved_awards  = ( new AwardService() )->list( null, AwardService::APPROVED );
        $award_total      = count( $approved_awards );
        foreach ( $approved_awards as $award ) {
            $totals = $payment_service->totals( $award );
            if ( $totals['progress'] === PaymentService::UNPAID ) {
                $unpaid_count++;
            } elseif ( $totals['progress'] === PaymentService::PART_PAID ) {
                $part_paid_count++;
            }
            if ( $totals['outstanding'] !== null && $totals['outstanding'] > 0 ) {
                $outstanding += $totals['outstanding'];
            }
        }
        $awards_url = add_query_arg( 'page', 'grants-awards', admin_url( 'admin.php' ) );

        include GRANTS_PLUGIN_DIR . 'templates/admin/dashboard.php';
    }
}
