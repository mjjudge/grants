<?php

namespace Rotary\Grants\Services;

use Rotary\Grants\Audit\AuditLogger;

defined( 'ABSPATH' ) || exit;

/**
 * Clearing test data before go-live (0.13.0).
 *
 * Every grants_* record is otherwise permanent by design (anonymise, never
 * delete). While the site is in testing mode (SettingsService::SITE_MODE),
 * an administrator may delete every application and everything hanging off
 * it, so the club can rehearse on the live site and start clean. Settings,
 * funding rounds and the audit log are kept; the reset itself is audited.
 * Once the site is marked live this is refused permanently — there is no
 * way back to testing mode from the screen.
 */
final class TestDataService {

    public const CONFIRMATION = 'DELETE TEST DATA';

    /** Child tables first. Rounds, settings and audit events are never touched. */
    private const TABLES = [
        'payments', 'award_conditions', 'awards', 'decisions', 'reviews', 'conflicts',
        'application_notes', 'notifications', 'submissions', 'applications',
        'preferences', 'amendments', 'contacts', 'organisations',
    ];

    /** @return array{applications:int, organisations:int, awards:int, payments:int} */
    public function counts(): array {
        global $wpdb;
        $out = [];
        foreach ( [ 'applications', 'organisations', 'awards', 'payments' ] as $t ) {
            $out[ $t ] = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}grants_{$t}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared — fixed table names
        }
        return $out;
    }

    /**
     * @return array<string,int>|\WP_Error Rows deleted per table.
     */
    public function reset( string $confirmation ): array|\WP_Error {
        if ( ! current_user_can( 'manage_options' ) ) {
            return new \WP_Error( 'forbidden', __( 'Only a site administrator can delete test data.', 'rotary-grants' ) );
        }
        if ( ( new SettingsService() )->is_live() ) {
            return new \WP_Error( 'live', __( 'This site has been marked as live, so test data can no longer be deleted. Records are anonymised under Privacy & Retention instead.', 'rotary-grants' ) );
        }
        if ( trim( $confirmation ) !== self::CONFIRMATION ) {
            return new \WP_Error( 'confirmation', sprintf( /* translators: %s: the confirmation phrase */ __( 'Type %s exactly to confirm.', 'rotary-grants' ), self::CONFIRMATION ) );
        }

        global $wpdb;
        $deleted = [];
        $wpdb->query( 'START TRANSACTION' );
        foreach ( self::TABLES as $t ) {
            $result = $wpdb->query( "DELETE FROM {$wpdb->prefix}grants_{$t}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared — fixed table names
            if ( $result === false ) {
                $wpdb->query( 'ROLLBACK' );
                return new \WP_Error( 'db_error', __( 'The test data could not be deleted. Nothing was changed. Please try again.', 'rotary-grants' ) );
            }
            $deleted[ $t ] = (int) $result;
        }
        $wpdb->query( 'COMMIT' );

        AuditLogger::record( 'test_data_reset', 'settings', null, [ 'deleted' => $deleted ] );
        return $deleted;
    }
}
