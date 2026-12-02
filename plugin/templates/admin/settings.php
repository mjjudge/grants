<?php
/**
 * Admin template — Rotary Grants Settings.
 *
 * Available variables:
 *   $values         array<string,string>  Field values keyed by setting key
 *                                         ('help_email', 'notification_recipients', 'approval_recipients',
 *                                         'privacy_notice_url', 'privacy_notice_version',
 *                                         'mail_from_name', 'mail_from_address',
 *                                         'notifications_paused' ['1'|'0'],
 *                                         'reporting_year_start_month' ['1'..'12']).
 *   $site_name      string                The site's name (shown as the From-name fallback).
 *   (also $values['retention_*_months'] and $values['retention_confirmed'] — G11,
 *    and $values['committee_page_id'] — G11a)
 *                                         After a failed save, these are what was submitted.
 *   $errors         array<string,string>  Error messages keyed by setting key
 *                                         (or 'forbidden' / 'db_error').
 *   $notice         string                'saved', 'error', 'test_reset', 'went_live', 'test_error', or ''.
 *   $can_admin      bool                  User is a site administrator (manage_options).
 *   $is_live        bool                  Site marked live (test data can no longer be deleted).
 *   $test_counts    array<string,int>     applications/organisations/awards/payments counts ([] unless admin and testing).
 *   $test_error     string                Error from the last test-data action, or ''.
 *   $test_nonce     array{0:string,1:string}  Nonce action and field for the testing forms.
 *   $test_phrase    string                Phrase to type to confirm deleting test data.
 *   $max_recipients int                   Maximum number of notification recipients.
 *   $payers         string[]              Display names of people given "Record and reverse payments"
 *                                         on their own account (emailed automatically when a grant is approved).
 *   $nonce_action   string                Nonce action for the form.
 *   $nonce_field    string                Nonce field name for the form.
 */
defined( 'ABSPATH' ) || exit;

$help_error       = $errors['help_email'] ?? '';
$recipients_error = $errors['notification_recipients'] ?? '';
$approval_error   = $errors['approval_recipients'] ?? '';
$privacy_error    = $errors['privacy_notice_url'] ?? '';
$version_error    = $errors['privacy_notice_version'] ?? '';
$field_ids        = [
    'help_email'              => 'grants-help-email',
    'notification_recipients' => 'grants-notification-recipients',
    'approval_recipients'     => 'grants-approval-recipients',
    'privacy_notice_url'      => 'grants-privacy-notice-url',
    'privacy_notice_version'  => 'grants-privacy-notice-version',
    'mail_from_name'          => 'grants-mail-from-name',
    'mail_from_address'       => 'grants-mail-from-address',
];
?>
<div class="wrap grants-admin">
    <h1><?php esc_html_e( 'Rotary Grants Settings', 'rotary-grants' ); ?></h1>

    <?php if ( $notice === 'saved' && ! $errors ) : ?>
        <div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Settings saved.', 'rotary-grants' ); ?></p></div>
    <?php endif; ?>

    <?php if ( $errors ) : ?>
        <div class="notice notice-error" id="grants-error-summary" tabindex="-1">
            <p><strong><?php esc_html_e( 'Settings were not saved. Please correct the following:', 'rotary-grants' ); ?></strong></p>
            <ul>
                <?php foreach ( $errors as $field => $message ) : ?>
                    <li>
                        <?php if ( isset( $field_ids[ $field ] ) ) : ?>
                            <a href="#<?php echo esc_attr( $field_ids[ $field ] ); ?>"><?php echo esc_html( $message ); ?></a>
                        <?php else : ?>
                            <?php echo esc_html( $message ); ?>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
        <script>document.getElementById('grants-error-summary').focus();</script>
    <?php endif; ?>

    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" novalidate>
        <input type="hidden" name="action" value="grants_settings_save">
        <?php wp_nonce_field( $nonce_action, $nonce_field ); ?>

        <p class="description"><span class="grants-required" aria-hidden="true">*</span> <?php esc_html_e( 'Needed before a funding round can open. You can save this page with any of them still blank and come back later.', 'rotary-grants' ); ?></p>

        <h2><?php esc_html_e( 'Applicant contact', 'rotary-grants' ); ?></h2>
        <table class="form-table" role="presentation">
            <tr>
                <th scope="row"><label for="grants-help-email"><?php esc_html_e( 'Help/contact email', 'rotary-grants' ); ?> <span class="grants-required" aria-hidden="true">*</span></label></th>
                <td>
                    <input type="email" id="grants-help-email" name="help_email" class="regular-text"
                           value="<?php echo esc_attr( $values['help_email'] ?? '' ); ?>"
                           aria-describedby="grants-help-email-desc<?php echo $help_error ? ' grants-help-email-error' : ''; ?>"
                           <?php echo $help_error ? 'aria-invalid="true"' : ''; ?>>
                    <?php if ( $help_error ) : ?>
                        <p class="grants-field-error" id="grants-help-email-error"><?php echo esc_html( $help_error ); ?></p>
                    <?php endif; ?>
                    <p class="description" id="grants-help-email-desc"><?php esc_html_e( 'Shown to applicants on the application form and in their acknowledgement email. A funding round cannot be opened until this is set.', 'rotary-grants' ); ?></p>
                </td>
            </tr>
        </table>

        <h2><?php esc_html_e( 'Staff notifications', 'rotary-grants' ); ?></h2>
        <table class="form-table" role="presentation">
            <tr>
                <th scope="row"><label for="grants-notification-recipients"><?php esc_html_e( 'New-application recipients', 'rotary-grants' ); ?> <span class="grants-required" aria-hidden="true">*</span></label></th>
                <td>
                    <textarea id="grants-notification-recipients" name="notification_recipients" rows="5" class="large-text code"
                              aria-describedby="grants-notification-recipients-desc<?php echo $recipients_error ? ' grants-notification-recipients-error' : ''; ?>"
                              <?php echo $recipients_error ? 'aria-invalid="true"' : ''; ?>><?php echo esc_textarea( $values['notification_recipients'] ?? '' ); ?></textarea>
                    <?php if ( $recipients_error ) : ?>
                        <p class="grants-field-error" id="grants-notification-recipients-error"><?php echo esc_html( $recipients_error ); ?></p>
                    <?php endif; ?>
                    <p class="description" id="grants-notification-recipients-desc">
                        <?php
                        echo esc_html( sprintf(
                            /* translators: %d: maximum number of recipients */
                            __( 'Staff email addresses told whenever a new application is submitted — one per line, or separated by commas (up to %d). This is separate from the acknowledgement the applicant receives. A funding round cannot be opened until at least one is set.', 'rotary-grants' ),
                            $max_recipients
                        ) );
                        ?>
                    </p>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="grants-approval-recipients"><?php esc_html_e( 'Grant-approved emails', 'rotary-grants' ); ?></label></th>
                <td>
                    <p>
                        <?php
                        if ( $payers ) {
                            echo esc_html( sprintf(
                                /* translators: %s: list of names */
                                __( 'When a grant is approved, these people are emailed automatically with the details and a link to record the payment, because they have "Record and reverse payments" on their own account: %s.', 'rotary-grants' ),
                                implode( ', ', $payers )
                            ) );
                        } else {
                            esc_html_e( 'Nobody has "Record and reverse payments" on their own account yet, so nobody is emailed automatically when a grant is approved. Give the treasurer that permission (Rotary Grants → Access), or add an address below.', 'rotary-grants' );
                        }
                        ?>
                    </p>
                    <textarea id="grants-approval-recipients" name="approval_recipients" rows="3" class="large-text code"
                              aria-describedby="grants-approval-recipients-desc<?php echo $approval_error ? ' grants-approval-recipients-error' : ''; ?>"
                              <?php echo $approval_error ? 'aria-invalid="true"' : ''; ?>><?php echo esc_textarea( $values['approval_recipients'] ?? '' ); ?></textarea>
                    <?php if ( $approval_error ) : ?>
                        <p class="grants-field-error" id="grants-approval-recipients-error"><?php echo esc_html( $approval_error ); ?></p>
                    <?php endif; ?>
                    <p class="description" id="grants-approval-recipients-desc"><?php esc_html_e( 'Optional: anyone else to email when a grant is approved — one per line. Leave empty if the people above are enough.', 'rotary-grants' ); ?></p>
                </td>
            </tr>
        </table>

        <h2><?php esc_html_e( 'Privacy notice', 'rotary-grants' ); ?></h2>
        <table class="form-table" role="presentation">
            <tr>
                <th scope="row"><label for="grants-privacy-notice-url"><?php esc_html_e( 'Privacy notice link', 'rotary-grants' ); ?> <span class="grants-required" aria-hidden="true">*</span></label></th>
                <td>
                    <input type="url" id="grants-privacy-notice-url" name="privacy_notice_url" class="regular-text"
                           value="<?php echo esc_attr( $values['privacy_notice_url'] ?? '' ); ?>"
                           aria-describedby="grants-privacy-notice-url-desc<?php echo $privacy_error ? ' grants-privacy-notice-url-error' : ''; ?>"
                           <?php echo $privacy_error ? 'aria-invalid="true"' : ''; ?>>
                    <?php if ( $privacy_error ) : ?>
                        <p class="grants-field-error" id="grants-privacy-notice-url-error"><?php echo esc_html( $privacy_error ); ?></p>
                    <?php endif; ?>
                    <p class="description" id="grants-privacy-notice-url-desc"><?php esc_html_e( 'Full address of the approved privacy notice applicants are asked to read. A funding round cannot be opened until this is set.', 'rotary-grants' ); ?></p>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="grants-privacy-notice-version"><?php esc_html_e( 'Privacy notice version', 'rotary-grants' ); ?></label></th>
                <td>
                    <input type="text" id="grants-privacy-notice-version" name="privacy_notice_version" class="regular-text"
                           value="<?php echo esc_attr( $values['privacy_notice_version'] ?? '' ); ?>"
                           aria-describedby="grants-privacy-notice-version-desc<?php echo $version_error ? ' grants-privacy-notice-version-error' : ''; ?>"
                           <?php echo $version_error ? 'aria-invalid="true"' : ''; ?>>
                    <?php if ( $version_error ) : ?>
                        <p class="grants-field-error" id="grants-privacy-notice-version-error"><?php echo esc_html( $version_error ); ?></p>
                    <?php endif; ?>
                    <p class="description" id="grants-privacy-notice-version-desc"><?php esc_html_e( 'A short label such as "2026-1". Change it whenever the notice wording changes — each application records the version that was shown.', 'rotary-grants' ); ?></p>
                </td>
            </tr>
        </table>

        <h2><?php esc_html_e( 'Email sending', 'rotary-grants' ); ?></h2>
        <table class="form-table" role="presentation">
            <?php
            foreach ( [
                'mail_from_name'    => [ __( 'From name', 'rotary-grants' ), 'text', sprintf( /* translators: %s: site name */ __( 'Shown as the sender of all Rotary Grants emails. Leave empty to use the site name ("%s").', 'rotary-grants' ), $site_name ) ],
                'mail_from_address' => [ __( 'From address', 'rotary-grants' ), 'email', __( 'An address on the site\'s own domain, so the domain\'s mail authentication (SPF/DKIM) covers it. Leave empty to use WordPress\'s normal sender. Replies go to the help/contact email above.', 'rotary-grants' ) ],
            ] as $key => [ $label, $type, $desc ] ) :
                $err = $errors[ $key ] ?? '';
                $id  = $field_ids[ $key ];
                ?>
                <tr>
                    <th scope="row"><label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label></th>
                    <td>
                        <input type="<?php echo esc_attr( $type ); ?>" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $key ); ?>" class="regular-text"
                               value="<?php echo esc_attr( $values[ $key ] ?? '' ); ?>"
                               aria-describedby="<?php echo esc_attr( $id . '-desc' . ( $err ? ' ' . $id . '-error' : '' ) ); ?>"
                               <?php echo $err ? 'aria-invalid="true"' : ''; ?>>
                        <?php if ( $err ) : ?>
                            <p class="grants-field-error" id="<?php echo esc_attr( $id . '-error' ); ?>"><?php echo esc_html( $err ); ?></p>
                        <?php endif; ?>
                        <p class="description" id="<?php echo esc_attr( $id . '-desc' ); ?>"><?php echo esc_html( $desc ); ?></p>
                    </td>
                </tr>
            <?php endforeach; ?>
            <tr>
                <th scope="row"><?php esc_html_e( 'Pause sending', 'rotary-grants' ); ?></th>
                <td>
                    <label for="grants-notifications-paused">
                        <input type="checkbox" id="grants-notifications-paused" name="notifications_paused" value="1" <?php checked( ( $values['notifications_paused'] ?? '0' ) === '1' ); ?>>
                        <?php esc_html_e( 'Hold all Rotary Grants emails in the queue instead of sending them', 'rotary-grants' ); ?>
                    </label>
                    <p class="description"><?php esc_html_e( 'Applications are still accepted and saved while paused. Untick to send everything that has been held (within a few minutes, or straight away from the Notifications screen).', 'rotary-grants' ); ?></p>
                </td>
            </tr>
        </table>

        <h2><?php esc_html_e( 'Reports', 'rotary-grants' ); ?></h2>
        <table class="form-table" role="presentation">
            <tr>
                <th scope="row"><label for="grants-reporting-year"><?php esc_html_e( 'Reporting year starts in', 'rotary-grants' ); ?></label></th>
                <td>
                    <select id="grants-reporting-year" name="reporting_year_start_month">
                        <?php for ( $m = 1; $m <= 12; $m++ ) : ?>
                            <option value="<?php echo esc_attr( (string) $m ); ?>" <?php selected( (string) ( $values['reporting_year_start_month'] ?? '1' ), (string) $m ); ?>><?php echo esc_html( wp_date( 'F', mktime( 12, 0, 0, $m, 1, 2000 ) ) ); ?></option>
                        <?php endfor; ?>
                    </select>
                    <p class="description"><?php esc_html_e( 'Used to group payments by the date they were made. January = calendar year; July = the Rotary year; or your charity\'s accounting year. Round-based reports are not affected.', 'rotary-grants' ); ?></p>
                </td>
            </tr>
        </table>

        <h2><?php esc_html_e( 'Funding rounds', 'rotary-grants' ); ?></h2>
        <table class="form-table" role="presentation">
            <tr>
                <th scope="row"><label for="grants-round-closing-time"><?php esc_html_e( 'Rounds close at', 'rotary-grants' ); ?></label></th>
                <td>
                    <input type="time" id="grants-round-closing-time" name="round_closing_time" value="<?php echo esc_attr( $values['round_closing_time'] ?? '17:00' ); ?>" step="60"<?php echo isset( $errors['round_closing_time'] ) ? ' aria-invalid="true"' : ''; ?>>
                    <?php if ( isset( $errors['round_closing_time'] ) ) : ?><p class="grants-field-error"><?php echo esc_html( $errors['round_closing_time'] ); ?></p><?php endif; ?>
                    <p class="description"><?php esc_html_e( 'Rounds are set up with dates only: they open at the start of the opening date (00:00) and close at this time on the closing date. Changing it affects rounds you save from now on, not rounds already saved.', 'rotary-grants' ); ?></p>
                </td>
            </tr>
        </table>

        <h2 id="grants-committee-page"><?php esc_html_e( 'Committee page', 'rotary-grants' ); ?></h2>
        <table class="form-table" role="presentation">
            <tr>
                <th scope="row"><label for="grants-committee-page-id"><?php esc_html_e( 'Committee page', 'rotary-grants' ); ?></label></th>
                <td>
                    <?php wp_dropdown_pages( [
                        'name'              => 'committee_page_id',
                        'id'                => 'grants-committee-page-id',
                        'selected'          => (int) ( $values['committee_page_id'] ?? 0 ),
                        'show_option_none'  => __( '— not set —', 'rotary-grants' ),
                        'option_none_value' => '0',
                        'post_status'       => [ 'publish', 'private' ],
                    ] ); ?>
                    <p class="description"><?php esc_html_e( 'The page where reviewers and decision makers sign in and work, outside WordPress admin. Put [rotary_grants_committee] on that page, then choose it here. Leave it out of your site\'s menus if you prefer; it shows only a sign-in form to visitors.', 'rotary-grants' ); ?></p>
                </td>
            </tr>
        </table>

        <h2 id="grants-retention"><?php esc_html_e( 'Retention', 'rotary-grants' ); ?></h2>
        <p class="description"><?php esc_html_e( 'How long personal details are kept before they are anonymised (awards and payments are always kept as financial records). The figures below are suggestions based on common UK charity practice — agree them with your trustees. Nothing is removed until someone presses Apply on the Privacy & retention screen.', 'rotary-grants' ); ?></p>
        <table class="form-table" role="presentation">
            <?php foreach ( [
                'retention_unsuccessful_months' => __( 'Applications without an award — after the decision', 'rotary-grants' ),
                'retention_award_months'        => __( 'Applications with an award — after the last payment', 'rotary-grants' ),
                'retention_contact_months'      => __( 'Former contacts — after they stop being the contact', 'rotary-grants' ),
                'retention_notification_months' => __( 'Email log recipients — after sending', 'rotary-grants' ),
            ] as $rk => $rlabel ) : $rerr = $errors[ $rk ] ?? ''; ?>
                <tr>
                    <th scope="row"><label for="grants-<?php echo esc_attr( $rk ); ?>"><?php echo esc_html( $rlabel ); ?></label></th>
                    <td>
                        <input type="number" min="1" max="240" class="small-text" id="grants-<?php echo esc_attr( $rk ); ?>" name="<?php echo esc_attr( $rk ); ?>" value="<?php echo esc_attr( (string) ( $values[ $rk ] ?? '' ) ); ?>"<?php echo $rerr ? ' aria-invalid="true"' : ''; ?>> <?php esc_html_e( 'months', 'rotary-grants' ); ?>
                        <?php if ( $rerr ) : ?><p class="grants-field-error"><?php echo esc_html( $rerr ); ?></p><?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <tr>
                <th scope="row"><?php esc_html_e( 'Confirmed', 'rotary-grants' ); ?></th>
                <td><label><input type="checkbox" name="retention_confirmed" value="1" <?php checked( ( $values['retention_confirmed'] ?? '0' ) === '1' ); ?>> <?php esc_html_e( 'Our trustees have agreed these retention periods', 'rotary-grants' ); ?></label></td>
            </tr>
        </table>

        <?php submit_button( __( 'Save settings', 'rotary-grants' ) ); ?>
    </form>

    <?php if ( $can_admin ) : ?>
        <hr>
        <h2 id="grants-testing"><?php esc_html_e( 'Testing and go-live', 'rotary-grants' ); ?></h2>
        <?php if ( $notice === 'test_reset' ) : ?><div class="notice notice-success inline"><p><?php esc_html_e( 'All test data has been deleted. Settings and funding rounds were kept.', 'rotary-grants' ); ?></p></div><?php endif; ?>
        <?php if ( $notice === 'went_live' ) : ?><div class="notice notice-success inline"><p><?php esc_html_e( 'The site is now marked as live.', 'rotary-grants' ); ?></p></div><?php endif; ?>
        <?php if ( $test_error !== '' ) : ?><div class="notice notice-error inline"><p><?php echo esc_html( $test_error ); ?></p></div><?php endif; ?>
        <?php if ( $is_live ) : ?>
            <p><strong><?php esc_html_e( 'Live.', 'rotary-grants' ); ?></strong> <?php esc_html_e( 'Records are kept permanently as the club\'s record; personal details are anonymised under Privacy & Retention. Test data can no longer be deleted.', 'rotary-grants' ); ?></p>
        <?php else : ?>
            <p><strong><?php esc_html_e( 'Testing.', 'rotary-grants' ); ?></strong> <?php esc_html_e( 'While you are testing, you can delete everything that has been submitted and start clean. When the club starts taking real applications, mark the site as live — after that nothing can be deleted from here.', 'rotary-grants' ); ?></p>
            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="grants-danger-box">
                <input type="hidden" name="action" value="grants_test_reset">
                <?php wp_nonce_field( $test_nonce[0], $test_nonce[1] ); ?>
                <h3><?php esc_html_e( 'Delete all test data', 'rotary-grants' ); ?></h3>
                <p><?php echo esc_html( sprintf(
                    /* translators: 1: applications, 2: organisations, 3: awards, 4: payments */
                    __( 'This permanently deletes %1$d application(s), %2$d organisation(s), %3$d award(s) and %4$d payment record(s), with every review, decision, note, conflict declaration, email-log entry and contact. Settings, funding rounds and the audit log are kept.', 'rotary-grants' ),
                    $test_counts['applications'] ?? 0, $test_counts['organisations'] ?? 0, $test_counts['awards'] ?? 0, $test_counts['payments'] ?? 0
                ) ); ?></p>
                <p><label for="grants-test-confirm"><?php echo esc_html( sprintf( /* translators: %s: confirmation phrase */ __( 'To confirm, type %s', 'rotary-grants' ), $test_phrase ) ); ?></label><br>
                    <input type="text" id="grants-test-confirm" name="confirmation" class="regular-text" autocomplete="off"></p>
                <p><button type="submit" class="button button-link-delete"><?php esc_html_e( 'Delete all test data', 'rotary-grants' ); ?></button></p>
            </form>
            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                <input type="hidden" name="action" value="grants_go_live">
                <?php wp_nonce_field( $test_nonce[0], $test_nonce[1] ); ?>
                <h3><?php esc_html_e( 'Go live', 'rotary-grants' ); ?></h3>
                <p><label><input type="checkbox" name="confirm_live" value="1"> <?php esc_html_e( 'Testing is finished and the club is ready to take real applications. I understand test data can no longer be deleted after this.', 'rotary-grants' ); ?></label></p>
                <p><button type="submit" class="button button-primary"><?php esc_html_e( 'Mark the site as live', 'rotary-grants' ); ?></button></p>
            </form>
        <?php endif; ?>
    <?php endif; ?>
</div>
