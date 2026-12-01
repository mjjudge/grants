<?php

namespace Rotary\Grants\Support;

defined( 'ABSPATH' ) || exit;

/**
 * "Not everyone sees this" markers for sections shown only to people with a
 * particular permission (recording decisions, payments, organisation
 * records), so a President or Treasurer doesn't assume every committee
 * member sees the same page. Names the people who do see it, taken from the
 * live permission settings, never from job titles.
 */
final class Visibility {

    private const MAX_NAMES = 6;

    /** @var array<string,string[]> */
    private static array $names = [];

    /** What holders of each capability can do, as finished phrases. */
    private static function phrases(): array {
        return [
            'grants_decide'               => __( 'record decisions', 'rotary-grants' ),
            'grants_manage_organisations' => __( 'manage organisation records', 'rotary-grants' ),
            'grants_pay'                  => __( 'record payments', 'rotary-grants' ),
            'grants_manage_rounds'        => __( 'manage funding rounds', 'rotary-grants' ),
            'manage_options'              => __( 'administer the website', 'rotary-grants' ),
        ];
    }

    /**
     * Display names of everyone who currently has $capability, sorted.
     *
     * @return string[]
     */
    public static function holders( string $capability ): array {
        if ( ! isset( self::$names[ $capability ] ) ) {
            $users = get_users( [ 'capability' => $capability, 'fields' => [ 'display_name' ], 'orderby' => 'display_name' ] );
            self::$names[ $capability ] = array_values( array_map( static fn( $u ) => (string) $u->display_name, $users ) );
        }
        return self::$names[ $capability ];
    }

    /** Plain-text sentence, e.g. "Only shown to people who can record decisions: A, B and C." */
    public static function text( string $capability ): string {
        $what  = self::phrases()[ $capability ] ?? $capability;
        $names = self::holders( $capability );
        if ( ! $names ) {
            /* translators: %s: what the permission allows, e.g. "record decisions" */
            return sprintf( __( 'Only shown to people who can %s.', 'rotary-grants' ), $what );
        }
        $shown = array_slice( $names, 0, self::MAX_NAMES );
        $more  = count( $names ) - count( $shown );
        $list  = implode( ', ', $shown );
        if ( $more > 0 ) {
            /* translators: 1: names, 2: number of further people */
            $list = sprintf( _n( '%1$s and %2$d other', '%1$s and %2$d others', $more, 'rotary-grants' ), $list, $more );
        }
        /* translators: 1: what the permission allows, 2: list of names */
        return sprintf( __( 'Only shown to people who can %1$s: %2$s.', 'rotary-grants' ), $what, $list );
    }

    /**
     * Ready-escaped HTML marker. $context 'portal' (committee page) or
     * 'admin' (back office) picks the CSS class.
     */
    public static function note( string $capability, string $context = 'portal' ): string {
        $class = $context === 'admin' ? 'grants-visibility' : 'grants-portal__visibility';
        return '<p class="' . esc_attr( $class ) . '"><strong>' . esc_html__( 'Not everyone sees this.', 'rotary-grants' ) . '</strong> '
            . esc_html( self::text( $capability ) ) . '</p>';
    }
}
