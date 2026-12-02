<?php
/**
 * Email template (plain text) — "grant approved" notice to the treasurer.
 *
 * Sent to everyone given "Record and reverse payments" on their own account,
 * plus the Settings "grant-approved" list. Says what was approved and links
 * to the payment page on the committee page. No bank details — the plugin
 * never holds them.
 *
 * Available variables (plain text — not HTML-escaped):
 *   string $reference, $fund_name, $round_label, $organisation, $from_name
 *   string $amount        Amount requested ('' if unknown)
 *   string $approved      Amount approved, e.g. "£500.00"
 *   string $previous      Earlier approved amount this replaces, or ''
 *   string $paid_so_far   Already paid against the award (revisions), or ''
 *   string $decided_on    Decision date, site format
 *   string $meeting       Meeting reference, or ''
 *   string $over_budget   Amount the round went over budget, or ''
 *   string $funding_note  Where the extra money comes from (when over budget), or ''
 *   list<array{text:string, before_payment:bool}> $conditions  Unmet conditions
 *   string $pay_url       Payment page (login required)
 *   bool   $is_testing    Site still in testing mode
 *   (also $received, $contact_name, $help_email, $admin_url — unused here)
 */
defined( 'ABSPATH' ) || exit;

$blocking = array_filter( $conditions, static fn( $c ) => $c['before_payment'] );

if ( $is_testing ) {
    echo __( 'TESTING: the grants system is still in testing mode, so this approval may be test data. Do not pay anything unless you know it is real.', 'rotary-grants' ) . "\n\n";
}

if ( $previous !== '' ) {
    echo __( 'A grant approval has been changed.', 'rotary-grants' ) . "\n\n";
} else {
    echo __( 'A grant has been approved.', 'rotary-grants' ) . "\n\n";
}

echo __( 'Pay to:', 'rotary-grants' ) . ' ' . $organisation . "\n";
echo __( 'Amount approved:', 'rotary-grants' ) . ' ' . $approved . "\n";
if ( $previous !== '' ) {
    echo __( 'This replaces the earlier approval of:', 'rotary-grants' ) . ' ' . $previous . "\n";
}
if ( $paid_so_far !== '' ) {
    echo __( 'Already paid:', 'rotary-grants' ) . ' ' . $paid_so_far . "\n";
}
if ( $amount !== '' ) {
    echo __( 'Amount they asked for:', 'rotary-grants' ) . ' ' . $amount . "\n";
}
echo __( 'Fund:', 'rotary-grants' ) . ' ' . $fund_name . "\n";
echo __( 'Funding round:', 'rotary-grants' ) . ' ' . $round_label . "\n";
echo __( 'Application reference:', 'rotary-grants' ) . ' ' . $reference . "\n";
if ( $decided_on !== '' ) {
    echo __( 'Approved on:', 'rotary-grants' ) . ' ' . $decided_on . ( $meeting !== '' ? ' (' . $meeting . ')' : '' ) . "\n";
}
if ( $over_budget !== '' ) {
    echo "\n";
    /* translators: %s: amount over budget */
    printf( __( 'This approval takes the round %s over its budget.', 'rotary-grants' ), $over_budget );
    echo "\n";
    if ( $funding_note !== '' ) {
        echo __( 'Where the extra money comes from:', 'rotary-grants' ) . ' ' . $funding_note . "\n";
    }
}

if ( $conditions ) {
    echo "\n" . __( 'Conditions:', 'rotary-grants' ) . "\n";
    foreach ( $conditions as $c ) {
        echo '- ' . $c['text'] . ( $c['before_payment'] ? ' ' . __( '(must be met before payment)', 'rotary-grants' ) : '' ) . "\n";
    }
}

echo "\n";
if ( $blocking ) {
    echo __( 'PLEASE DO NOT PAY YET. The conditions marked "must be met before payment" have to be ticked off first. The payment page will tell you when it is ready.', 'rotary-grants' ) . "\n\n";
} else {
    echo __( 'What to do:', 'rotary-grants' ) . "\n";
    echo __( '1. Pay the organisation through the club\'s bank as usual.', 'rotary-grants' ) . "\n";
    echo __( '2. Open the link below and press "Record this payment".', 'rotary-grants' ) . "\n\n";
}

echo __( 'Payment page (you will need to log in):', 'rotary-grants' ) . "\n" . $pay_url . "\n\n";
echo __( 'You are receiving this because you can record grant payments, or your address is in the grant-approved list (Rotary Grants → Settings).', 'rotary-grants' ) . "\n";
