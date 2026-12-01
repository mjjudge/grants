<?php
/**
 * Admin template — Rotary Grants dashboard: what needs attention.
 *
 * Available variables:
 *   $help_email_set   bool    Whether a help/contact email is configured.
 *   $recipient_count  int     Number of configured staff notification recipients.
 *   $privacy_set      bool    Whether a privacy notice link is configured.
 *   $setup_complete   bool    All three of the above are set.
 *   $can_settings     bool    Whether the current user may open Settings.
 *   $settings_url     string  URL of the Settings screen.
 *   $mail_counts      array<string,int>  Notification counts by status (pending/sent/failed).
 *   $mail_paused      bool    Whether email sending is paused in Settings.
 *   $mail_url         string  URL of the Notifications screen.
 *   $is_live          bool    Site marked live in Settings → Testing and go-live.
 *   $testing_url      string  That section's URL ('' unless the user is an administrator).
 *   $rounds           list<array{round:object, phase:string, app_count:int}>  Open and closed rounds, newest first.
 *   $draft_count      int     Number of draft rounds.
 *   $rounds_url       string  Funding Rounds screen URL.
 *   $add_round_url    string  Add Round URL, or '' if the user may not manage rounds.
 *   $app_counts       array<string,int>  received / under_review / more_info_requested => count (duplicates excluded).
 *   $app_total        int     All applications, any status.
 *   $applications_url string  Applications screen URL (add &status=… to filter).
 *   $unpaid_count     int     Approved awards with nothing paid.
 *   $part_paid_count  int     Approved awards partly paid.
 *   $outstanding      int     Total still to pay on approved awards, in pence.
 *   $award_total      int     Approved awards (any payment progress).
 *   $awards_url       string  Awards screen URL.
 */
defined( 'ABSPATH' ) || exit;

use Rotary\Grants\Services\ApplicationStatus;
use Rotary\Grants\Services\RoundStatus;
use Rotary\Grants\Support\Money;
use Rotary\Grants\Support\SiteTime;

$phase_labels = [
    'scheduled'       => __( 'Open — not yet accepting (scheduled)', 'rotary-grants' ),
    'accepting'       => __( 'Open — accepting applications', 'rotary-grants' ),
    'deadline_passed' => __( 'Open — deadline passed', 'rotary-grants' ),
];
$app_labels = [
    ApplicationStatus::RECEIVED            => __( 'New — not yet looked at', 'rotary-grants' ),
    ApplicationStatus::UNDER_REVIEW        => __( 'Under review — waiting for a decision', 'rotary-grants' ),
    ApplicationStatus::MORE_INFO_REQUESTED => __( 'Waiting for the applicant to reply', 'rotary-grants' ),
];
$setup_rows = [
    [ $help_email_set, __( 'Help/contact email', 'rotary-grants' ), __( 'Set', 'rotary-grants' ) ],
    [ $recipient_count > 0, __( 'Staff notification recipients', 'rotary-grants' ),
      /* translators: %d: number of recipients */
      sprintf( _n( '%d recipient', '%d recipients', $recipient_count, 'rotary-grants' ), $recipient_count ) ],
    [ $privacy_set, __( 'Privacy notice link', 'rotary-grants' ), __( 'Set', 'rotary-grants' ) ],
];
?>
<div class="wrap grants-admin grants-dashboard">
    <h1><?php esc_html_e( 'Rotary Grants', 'rotary-grants' ); ?></h1>

    <?php if ( ! $is_live ) : ?>
        <div class="notice notice-info inline"><p>
            <strong><?php esc_html_e( 'Testing mode.', 'rotary-grants' ); ?></strong>
            <?php esc_html_e( 'Anything submitted now can be deleted before launch. Mark the site as live when the club starts taking real applications.', 'rotary-grants' ); ?>
            <?php if ( $testing_url !== '' ) : ?><a href="<?php echo esc_url( $testing_url ); ?>"><?php esc_html_e( 'Testing and go-live', 'rotary-grants' ); ?></a><?php endif; ?>
        </p></div>
    <?php endif; ?>

    <?php if ( $mail_counts['failed'] > 0 ) : ?>
        <div class="notice notice-error inline"><p>
            <?php
            /* translators: %d: number of failed emails */
            echo esc_html( sprintf( _n( '%d email could not be sent.', '%d emails could not be sent.', $mail_counts['failed'], 'rotary-grants' ), $mail_counts['failed'] ) );
            ?>
            <a href="<?php echo esc_url( add_query_arg( 'status', 'failed', $mail_url ) ); ?>"><?php esc_html_e( 'Review failed emails', 'rotary-grants' ); ?></a>
        </p></div>
    <?php endif; ?>
    <?php if ( $mail_paused ) : ?>
        <div class="notice notice-warning inline"><p>
            <?php
            /* translators: %d: number of held emails */
            echo esc_html( sprintf( __( 'Email sending is paused in Settings. %d email(s) are being held.', 'rotary-grants' ), $mail_counts['pending'] ) );
            ?>
        </p></div>
    <?php endif; ?>

    <?php if ( ! $setup_complete ) : ?>
        <h2><?php esc_html_e( 'Finish setup', 'rotary-grants' ); ?></h2>
        <p><?php esc_html_e( 'These must be set in Settings before a funding round can open.', 'rotary-grants' ); ?></p>
        <table class="widefat striped grants-config-status">
            <tbody>
                <?php foreach ( $setup_rows as [ $ok, $label, $ok_text ] ) : ?>
                    <tr>
                        <th scope="row"><?php echo esc_html( $label ); ?></th>
                        <td>
                            <?php if ( $ok ) : ?>
                                <span class="grants-status grants-status--ok"><?php echo esc_html( $ok_text ); ?></span>
                            <?php else : ?>
                                <span class="grants-status grants-status--missing"><?php esc_html_e( 'Not set', 'rotary-grants' ); ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php if ( $can_settings ) : ?>
            <p><a class="button button-primary" href="<?php echo esc_url( $settings_url ); ?>"><?php esc_html_e( 'Open Settings', 'rotary-grants' ); ?></a></p>
        <?php endif; ?>
    <?php endif; ?>

    <h2><?php esc_html_e( 'Funding rounds', 'rotary-grants' ); ?></h2>
    <?php if ( ! $rounds ) : ?>
        <p>
            <?php esc_html_e( 'No funding round is open at the moment.', 'rotary-grants' ); ?>
            <?php if ( $draft_count ) : ?>
                <?php
                /* translators: %d: number of draft rounds */
                echo esc_html( sprintf( _n( '%d round is being prepared (draft).', '%d rounds are being prepared (draft).', $draft_count, 'rotary-grants' ), $draft_count ) );
                ?>
                <a href="<?php echo esc_url( $rounds_url ); ?>"><?php esc_html_e( 'See funding rounds', 'rotary-grants' ); ?></a>
            <?php elseif ( $add_round_url ) : ?>
                <a class="button" href="<?php echo esc_url( $add_round_url ); ?>"><?php esc_html_e( 'Add a funding round', 'rotary-grants' ); ?></a>
            <?php endif; ?>
        </p>
    <?php else : ?>
        <table class="widefat striped">
            <thead>
                <tr>
                    <th scope="col"><?php esc_html_e( 'Round', 'rotary-grants' ); ?></th>
                    <th scope="col"><?php esc_html_e( 'Status', 'rotary-grants' ); ?></th>
                    <th scope="col"><?php esc_html_e( 'Closes', 'rotary-grants' ); ?></th>
                    <th scope="col"><?php esc_html_e( 'Applications', 'rotary-grants' ); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ( $rounds as $item ) : $r = $item['round']; ?>
                    <tr>
                        <td><strong><a href="<?php echo esc_url( add_query_arg( [ 'action' => 'edit', 'id' => $r->id ], $rounds_url ) ); ?>"><?php echo esc_html( $r->label ); ?></a></strong><br>
                            <span class="description"><?php echo esc_html( $r->fund_name ); ?></span></td>
                        <td><?php echo esc_html( $phase_labels[ $item['phase'] ] ?? RoundStatus::label( $r->status ) ); ?></td>
                        <td><?php echo esc_html( SiteTime::display( $r->closes_at ) ?: '—' ); ?></td>
                        <td><a href="<?php echo esc_url( add_query_arg( 'round_id', $r->id, $applications_url ) ); ?>"><?php echo esc_html( (string) $item['app_count'] ); ?></a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php if ( $draft_count ) : ?>
            <p class="description">
                <?php
                /* translators: %d: number of draft rounds */
                echo esc_html( sprintf( _n( 'Plus %d round being prepared (draft).', 'Plus %d rounds being prepared (draft).', $draft_count, 'rotary-grants' ), $draft_count ) );
                ?>
            </p>
        <?php endif; ?>
    <?php endif; ?>

    <h2><?php esc_html_e( 'Applications to deal with', 'rotary-grants' ); ?></h2>
    <?php if ( $app_total === 0 ) : ?>
        <p><?php esc_html_e( 'No applications yet.', 'rotary-grants' ); ?></p>
    <?php elseif ( array_sum( $app_counts ) === 0 ) : ?>
        <p><?php esc_html_e( 'Nothing waiting — every application has a decision or has been withdrawn.', 'rotary-grants' ); ?>
            <a href="<?php echo esc_url( $applications_url ); ?>"><?php esc_html_e( 'All applications', 'rotary-grants' ); ?></a></p>
    <?php else : ?>
        <table class="widefat striped grants-config-status">
            <tbody>
                <?php foreach ( $app_counts as $status => $count ) : ?>
                    <tr>
                        <th scope="row"><?php echo esc_html( $app_labels[ $status ] ); ?></th>
                        <td><?php if ( $count > 0 ) : ?>
                            <a href="<?php echo esc_url( add_query_arg( 'status', $status, $applications_url ) ); ?>"><strong><?php echo esc_html( (string) $count ); ?></strong></a>
                        <?php else : ?>0<?php endif; ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <h2><?php esc_html_e( 'Awards to pay', 'rotary-grants' ); ?></h2>
    <?php if ( $award_total === 0 ) : ?>
        <p><?php esc_html_e( 'No awards approved yet.', 'rotary-grants' ); ?></p>
    <?php elseif ( $unpaid_count + $part_paid_count === 0 ) : ?>
        <p><?php esc_html_e( 'Every approved award has been paid in full.', 'rotary-grants' ); ?>
            <a href="<?php echo esc_url( $awards_url ); ?>"><?php esc_html_e( 'All awards', 'rotary-grants' ); ?></a></p>
    <?php else : ?>
        <table class="widefat striped grants-config-status">
            <tbody>
                <tr><th scope="row"><?php esc_html_e( 'Unpaid', 'rotary-grants' ); ?></th><td><?php echo esc_html( (string) $unpaid_count ); ?></td></tr>
                <tr><th scope="row"><?php esc_html_e( 'Part paid', 'rotary-grants' ); ?></th><td><?php echo esc_html( (string) $part_paid_count ); ?></td></tr>
                <tr><th scope="row"><?php esc_html_e( 'Still to pay', 'rotary-grants' ); ?></th><td><strong><?php echo esc_html( Money::format_gbp( $outstanding ) ); ?></strong></td></tr>
            </tbody>
        </table>
        <p><a class="button" href="<?php echo esc_url( $awards_url ); ?>"><?php esc_html_e( 'Go to Awards', 'rotary-grants' ); ?></a></p>
    <?php endif; ?>

    <?php if ( $setup_complete && $can_settings ) : ?>
        <p class="description" style="margin-top:2em;">
            <?php esc_html_e( 'Setup complete: help email, notification recipients and privacy link are all set.', 'rotary-grants' ); ?>
            <a href="<?php echo esc_url( $settings_url ); ?>"><?php esc_html_e( 'Settings', 'rotary-grants' ); ?></a>
        </p>
    <?php endif; ?>
</div>
