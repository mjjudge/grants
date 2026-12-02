<?php

namespace Rotary\Grants\Services;

defined( 'ABSPATH' ) || exit;

/**
 * Reads and writes grants_settings. The only code that touches that table.
 *
 * Keys are whitelisted. Saving requires grants_manage_settings (checked here,
 * not only in the admin controller), validates every value before writing
 * any of them, and records an audit event naming the changed keys — never
 * the email addresses themselves.
 */
class SettingsService {

    public const HELP_EMAIL              = 'help_email';
    public const NOTIFICATION_RECIPIENTS = 'notification_recipients';
    /** Extra addresses told when a grant is approved (on top of everyone given grants_pay). */
    public const APPROVAL_RECIPIENTS     = 'approval_recipients';
    public const PRIVACY_NOTICE_URL      = 'privacy_notice_url';
    public const PRIVACY_NOTICE_VERSION  = 'privacy_notice_version';
    public const MAIL_FROM_NAME          = 'mail_from_name';
    public const MAIL_FROM_ADDRESS       = 'mail_from_address';
    public const NOTIFICATIONS_PAUSED    = 'notifications_paused';
    public const REPORTING_YEAR_START    = 'reporting_year_start_month';
    /** Time of day (site time, HH:MM) every round closes on its closing date; rounds open at 00:00. */
    public const ROUND_CLOSING_TIME      = 'round_closing_time';
    /** 'testing' (default: test data may be deleted) or 'live' (one-way — see TestDataService). */
    public const SITE_MODE               = 'site_mode';

    /** Retention periods in months, per category (G11). Suggested defaults — each club confirms its own. */
    public const RETENTION = [
        'retention_unsuccessful_months'  => 24,
        'retention_award_months'         => 84,
        'retention_contact_months'       => 36,
        'retention_notification_months'  => 12,
    ];
    public const RETENTION_CONFIRMED = 'retention_confirmed';
    public const COMMITTEE_PAGE_ID   = 'committee_page_id';

    /** Upper bound on staff notification recipients — a typo guard, not a policy. */
    public const MAX_RECIPIENTS = 20;

    /** @var array<string, string> */
    private const DEFAULTS = [
        self::HELP_EMAIL              => '',
        self::NOTIFICATION_RECIPIENTS => '',
        self::APPROVAL_RECIPIENTS     => '',
        self::PRIVACY_NOTICE_URL      => '',
        self::PRIVACY_NOTICE_VERSION  => '',
        // Blank = fall back to the site's name / WordPress's own sender, so a
        // fresh install for any club works. Each club sets its own (Rotary in
        // the Vale: funds@rotaryinthevale.org — DEC-011).
        self::MAIL_FROM_NAME          => '',
        self::MAIL_FROM_ADDRESS       => '',
        self::NOTIFICATIONS_PAUSED    => '0',
        // 1 = calendar year; 7 = Rotary year (July–June); 4 = April–March…
        self::REPORTING_YEAR_START    => '1',
        self::ROUND_CLOSING_TIME      => '17:00',
        self::SITE_MODE               => 'testing',
        'retention_unsuccessful_months' => '24',
        'retention_award_months'        => '84',
        'retention_contact_months'      => '36',
        'retention_notification_months' => '12',
        self::RETENTION_CONFIRMED       => '0',
        self::COMMITTEE_PAGE_ID         => '0',
    ];

    /** @var array<string, string>|null Per-request cache of stored values. */
    private static ?array $cache = null;

    public function get( string $key ): string {
        if ( ! array_key_exists( $key, self::DEFAULTS ) ) {
            return '';
        }
        return $this->load()[ $key ] ?? self::DEFAULTS[ $key ];
    }

    /** Sender name actually used: the setting, or the site's name. */
    public function mail_from_name(): string {
        return $this->get( self::MAIL_FROM_NAME ) ?: wp_specialchars_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES );
    }

    public function reporting_year_start_month(): int {
        return max( 1, min( 12, (int) $this->get( self::REPORTING_YEAR_START ) ) );
    }

    public function is_live(): bool {
        return $this->get( self::SITE_MODE ) === 'live';
    }

    /**
     * Mark the site live: test data can no longer be deleted. One-way — not
     * reversible from any screen. Administrator only.
     */
    public function mark_live(): true|\WP_Error {
        if ( ! current_user_can( 'manage_options' ) ) {
            return new \WP_Error( 'forbidden', __( 'Only a site administrator can mark the site as live.', 'rotary-grants' ) );
        }
        if ( $this->is_live() ) {
            return true;
        }
        global $wpdb;
        $ok = $wpdb->replace(
            $wpdb->prefix . 'grants_settings',
            [ 'setting_key' => self::SITE_MODE, 'setting_value' => 'live', 'updated_at' => current_time( 'mysql', true ), 'updated_by_user_id' => get_current_user_id() ],
            [ '%s', '%s', '%s', '%d' ]
        );
        self::$cache = null;
        if ( $ok === false ) {
            return new \WP_Error( 'db_error', __( 'Settings could not be saved. Please try again.', 'rotary-grants' ) );
        }
        \Rotary\Grants\Audit\AuditLogger::record( 'site_marked_live', 'settings', null, [] );
        return true;
    }

    /** "HH:MM" — the time rounds close on their closing date (default 17:00). */
    public function round_closing_time(): string {
        $t = $this->get( self::ROUND_CLOSING_TIME );
        return preg_match( '/^(?:[01]\d|2[0-3]):[0-5]\d$/', $t ) ? $t : '17:00';
    }

    public function retention_months( string $key ): int {
        return max( 1, (int) $this->get( $key ) );
    }

    public function retention_confirmed(): bool {
        return $this->get( self::RETENTION_CONFIRMED ) === '1';
    }

    public function notifications_paused(): bool {
        return $this->get( self::NOTIFICATIONS_PAUSED ) === '1';
    }

    public function help_email(): string {
        return $this->get( self::HELP_EMAIL );
    }

    /**
     * Configured staff notification recipients, as a list of addresses.
     *
     * @return string[]
     */
    public function notification_recipients(): array {
        return self::parse_email_list( $this->get( self::NOTIFICATION_RECIPIENTS ) )['valid'];
    }

    /**
     * Extra "grant approved" recipients from Settings (people given the
     * payment permission are added automatically — NotificationService).
     *
     * @return string[]
     */
    public function approval_recipients(): array {
        return self::parse_email_list( $this->get( self::APPROVAL_RECIPIENTS ) )['valid'];
    }

    /**
     * Split a comma/semicolon/whitespace-separated list of addresses.
     * Duplicates (case-insensitive) are dropped, keeping the first spelling.
     *
     * @return array{valid: string[], invalid: string[]}
     */
    public static function parse_email_list( string $raw ): array {
        $valid   = [];
        $invalid = [];
        $seen    = [];

        foreach ( preg_split( '/[\s,;]+/', $raw, -1, PREG_SPLIT_NO_EMPTY ) as $candidate ) {
            if ( ! is_email( $candidate ) ) {
                $invalid[] = $candidate;
                continue;
            }
            $folded = strtolower( $candidate );
            if ( isset( $seen[ $folded ] ) ) {
                continue;
            }
            $seen[ $folded ] = true;
            $valid[]         = $candidate;
        }

        return [ 'valid' => $valid, 'invalid' => $invalid ];
    }

    /**
     * Validate and save settings. Nothing is written unless every value is valid.
     *
     * @param array<string, string> $input Already sanitised by the controller.
     * @return true|\WP_Error WP_Error codes are setting keys (field errors) or
     *                        'forbidden' / 'db_error'.
     */
    public function save( array $input ): true|\WP_Error {
        if ( ! current_user_can( 'grants_manage_settings' ) ) {
            return new \WP_Error( 'forbidden', __( 'You do not have permission to change Rotary Grants settings.', 'rotary-grants' ) );
        }

        $errors = new \WP_Error();
        $clean  = [];

        // Help email — optional here; opening a round will require it (G02).
        $help = trim( (string) ( $input[ self::HELP_EMAIL ] ?? '' ) );
        if ( $help !== '' && ! is_email( $help ) ) {
            $errors->add( self::HELP_EMAIL, __( 'Enter a valid email address, or leave the field empty.', 'rotary-grants' ) );
        }
        $clean[ self::HELP_EMAIL ] = $help;

        // Notification recipients — stored one per line.
        $parsed = self::parse_email_list( (string) ( $input[ self::NOTIFICATION_RECIPIENTS ] ?? '' ) );
        if ( $parsed['invalid'] ) {
            $errors->add(
                self::NOTIFICATION_RECIPIENTS,
                sprintf(
                    /* translators: %s: comma-separated list of rejected entries */
                    __( 'These are not valid email addresses: %s', 'rotary-grants' ),
                    implode( ', ', $parsed['invalid'] )
                )
            );
        } elseif ( count( $parsed['valid'] ) > self::MAX_RECIPIENTS ) {
            $errors->add(
                self::NOTIFICATION_RECIPIENTS,
                sprintf(
                    /* translators: %d: maximum number of recipients */
                    __( 'Enter no more than %d notification recipients.', 'rotary-grants' ),
                    self::MAX_RECIPIENTS
                )
            );
        }
        $clean[ self::NOTIFICATION_RECIPIENTS ] = implode( "\n", $parsed['valid'] );

        // Grant-approved recipients — optional, stored one per line.
        $approval = self::parse_email_list( (string) ( $input[ self::APPROVAL_RECIPIENTS ] ?? '' ) );
        if ( $approval['invalid'] ) {
            $errors->add(
                self::APPROVAL_RECIPIENTS,
                sprintf(
                    /* translators: %s: comma-separated list of rejected entries */
                    __( 'These are not valid email addresses: %s', 'rotary-grants' ),
                    implode( ', ', $approval['invalid'] )
                )
            );
        } elseif ( count( $approval['valid'] ) > self::MAX_RECIPIENTS ) {
            $errors->add(
                self::APPROVAL_RECIPIENTS,
                sprintf(
                    /* translators: %d: maximum number of recipients */
                    __( 'Enter no more than %d addresses.', 'rotary-grants' ),
                    self::MAX_RECIPIENTS
                )
            );
        }
        $clean[ self::APPROVAL_RECIPIENTS ] = implode( "\n", $approval['valid'] );

        // Privacy notice — optional here; opening a round will require the link.
        $url = trim( (string) ( $input[ self::PRIVACY_NOTICE_URL ] ?? '' ) );
        if ( $url !== '' && ( ! filter_var( $url, FILTER_VALIDATE_URL ) || ! in_array( strtolower( (string) wp_parse_url( $url, PHP_URL_SCHEME ) ), [ 'http', 'https' ], true ) ) ) {
            $errors->add( self::PRIVACY_NOTICE_URL, __( 'Enter a full web address starting with https:// (or http://), or leave the field empty.', 'rotary-grants' ) );
        }
        $clean[ self::PRIVACY_NOTICE_URL ] = $url;

        $version = trim( (string) ( $input[ self::PRIVACY_NOTICE_VERSION ] ?? '' ) );
        if ( mb_strlen( $version ) > 50 ) {
            $errors->add( self::PRIVACY_NOTICE_VERSION, __( 'The privacy notice version must be 50 characters or fewer.', 'rotary-grants' ) );
        }
        $clean[ self::PRIVACY_NOTICE_VERSION ] = $version;

        // Sender identity — empty means "use the site's defaults".
        $from_address = trim( (string) ( $input[ self::MAIL_FROM_ADDRESS ] ?? '' ) );
        if ( $from_address !== '' && ! is_email( $from_address ) ) {
            $errors->add( self::MAIL_FROM_ADDRESS, __( 'Enter a valid email address, or leave the field empty to use WordPress\'s normal sender.', 'rotary-grants' ) );
        }
        $clean[ self::MAIL_FROM_ADDRESS ] = $from_address;

        $from_name = trim( (string) preg_replace( '/[\r\n\t]+/', ' ', (string) ( $input[ self::MAIL_FROM_NAME ] ?? '' ) ) );
        if ( mb_strlen( $from_name ) > 100 || preg_match( '/[<>"@]/', $from_name ) ) {
            $errors->add( self::MAIL_FROM_NAME, __( 'Enter a plain name of 100 characters or fewer, without < > " or @.', 'rotary-grants' ) );
        }
        $clean[ self::MAIL_FROM_NAME ] = $from_name;

        $month = (string) ( $input[ self::REPORTING_YEAR_START ] ?? '1' );
        if ( ! preg_match( '/^(?:[1-9]|1[0-2])$/', $month ) ) {
            $errors->add( self::REPORTING_YEAR_START, __( 'Choose the month the reporting year starts.', 'rotary-grants' ) );
            $month = '1';
        }
        $clean[ self::REPORTING_YEAR_START ] = $month;

        $closing = trim( (string) ( $input[ self::ROUND_CLOSING_TIME ] ?? '17:00' ) );
        if ( ! preg_match( '/^(?:[01]\d|2[0-3]):[0-5]\d$/', $closing ) ) {
            $errors->add( self::ROUND_CLOSING_TIME, __( 'Enter a time such as 17:00.', 'rotary-grants' ) );
            $closing = '17:00';
        }
        $clean[ self::ROUND_CLOSING_TIME ] = $closing;

        foreach ( self::RETENTION as $key => $default ) {
            $raw = trim( (string) ( $input[ $key ] ?? $default ) );
            if ( ! preg_match( '/^\d{1,3}$/', $raw ) || (int) $raw < 1 || (int) $raw > 240 ) {
                $errors->add( $key, __( 'Enter a number of months between 1 and 240.', 'rotary-grants' ) );
                $raw = (string) $default;
            }
            $clean[ $key ] = (string) (int) $raw;
        }
        $clean[ self::RETENTION_CONFIRMED ] = ( $input[ self::RETENTION_CONFIRMED ] ?? '' ) === '1' ? '1' : '0';

        $page_id = (int) ( $input[ self::COMMITTEE_PAGE_ID ] ?? 0 );
        if ( $page_id && get_post_type( $page_id ) !== 'page' ) {
            $errors->add( self::COMMITTEE_PAGE_ID, __( 'Choose a page.', 'rotary-grants' ) );
            $page_id = 0;
        }
        $clean[ self::COMMITTEE_PAGE_ID ] = (string) $page_id;

        $clean[ self::NOTIFICATIONS_PAUSED ] = ( $input[ self::NOTIFICATIONS_PAUSED ] ?? '' ) === '1' ? '1' : '0';

        if ( $errors->has_errors() ) {
            return $errors;
        }

        global $wpdb;
        $table   = $wpdb->prefix . 'grants_settings';
        $now     = current_time( 'mysql', true );
        $actor   = get_current_user_id();
        $current = $this->load();
        $changed = [];

        foreach ( $clean as $key => $value ) {
            if ( ( $current[ $key ] ?? self::DEFAULTS[ $key ] ) === $value ) {
                continue;
            }
            $ok = $wpdb->replace(
                $table,
                [
                    'setting_key'        => $key,
                    'setting_value'      => $value,
                    'updated_at'         => $now,
                    'updated_by_user_id' => $actor,
                ],
                [ '%s', '%s', '%s', '%d' ]
            );
            if ( $ok === false ) {
                self::$cache = null;
                return new \WP_Error( 'db_error', __( 'Settings could not be saved. Please try again.', 'rotary-grants' ) );
            }
            $changed[] = $key;
        }

        self::$cache = null;

        if ( $changed ) {
            \Rotary\Grants\Audit\AuditLogger::record(
                'settings_updated',
                'settings',
                null,
                [
                    'changed'         => $changed,
                    'help_email_set'  => $clean[ self::HELP_EMAIL ] !== '',
                    'recipient_count' => count( $parsed['valid'] ),
                    'approval_recipient_count' => count( $approval['valid'] ),
                    'privacy_version' => $clean[ self::PRIVACY_NOTICE_VERSION ],
                    'paused'          => $clean[ self::NOTIFICATIONS_PAUSED ] === '1',
                ]
            );
        }

        return true;
    }

    /**
     * @return array<string, string>
     */
    private function load(): array {
        if ( self::$cache !== null ) {
            return self::$cache;
        }

        global $wpdb;
        $table = $wpdb->prefix . 'grants_settings';
        // No user input in this query.
        $rows = $wpdb->get_results( "SELECT setting_key, setting_value FROM {$table}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

        self::$cache = [];
        foreach ( (array) $rows as $row ) {
            if ( array_key_exists( $row->setting_key, self::DEFAULTS ) ) {
                self::$cache[ $row->setting_key ] = (string) $row->setting_value;
            }
        }
        return self::$cache;
    }
}
