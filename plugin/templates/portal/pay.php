<?php
/**
 * Portal template — record a payment for one award (treasurer, grants_pay).
 * Written for someone who isn't technical: plain questions, the amount
 * already filled in, and corrections that never delete anything.
 *
 * Available variables: common portal vars (see _nav.php; also $notice, $nonce_action, $nonce_field,
 * $is_committee bool, $can_pay bool) plus
 *   $award       object       Award row.
 *   $payee       string       Organisation being paid.
 *   $round       object|null  Funding round.
 *   $app         object|null  Application the award came from.
 *   $totals      array{approved:int|null, net_paid:int, outstanding:int|null, progress:string}
 *   $ledger      object[]     PaymentService::ledger() rows, oldest first.
 *   $conditions  object[]     "Before payment" conditions not yet met.
 *   $methods     array<string,string>  Payment method => label.
 *   $error       string       Message from the last failed attempt.
 *   $values      array<string,string>  What was typed in the failed attempt.
 *   $command_key string       One-time key so a double click never records twice.
 */
defined( 'ABSPATH' ) || exit;

use Rotary\Grants\Services\AwardService;
use Rotary\Grants\Services\PaymentService;
use Rotary\Grants\Support\Money;
use Rotary\Grants\Support\Visibility;

$crumbs  = [ __( 'Payments to make', 'rotary-grants' ) => $base . '#grants-to-pay', $payee => '' ];
$v       = static fn( string $k, string $default = '' ): string => (string) ( $values[ $k ] ?? $default );
$day     = static fn( ?string $d ): string => $d ? wp_date( 'j F Y', strtotime( $d . ' 12:00:00' ) ) : '—';
$owed    = (int) ( $totals['outstanding'] ?? 0 );
$can_record = $award->status === AwardService::APPROVED && $award->approved_pence !== null && $owed > 0 && ! $conditions;
$notices = [
    'paid'             => $owed > 0
        /* translators: %s: amount */
        ? sprintf( __( 'Payment recorded — thank you. Still to pay on this grant: %s.', 'rotary-grants' ), Money::format_gbp( $owed ) )
        : __( 'Payment recorded — thank you. This grant is now paid in full.', 'rotary-grants' ),
    'already_recorded' => __( 'That payment had already been recorded, so it has not been added twice.', 'rotary-grants' ),
    'reversed'         => __( 'Correction recorded. The figures below have been updated.', 'rotary-grants' ),
];
$form = static function ( string $action ) use ( $nonce_action, $nonce_field, $award ): void {
    echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
    echo '<input type="hidden" name="action" value="' . esc_attr( 'grants_portal_payment_' . $action ) . '">';
    echo '<input type="hidden" name="award_id" value="' . esc_attr( (string) $award->id ) . '">';
    wp_nonce_field( $nonce_action, $nonce_field );
};
include __DIR__ . '/_nav.php';
?>
<?php if ( isset( $notices[ $notice ] ) ) : ?>
    <p class="grants-portal__notice" role="status"><?php echo esc_html( $notices[ $notice ] ); ?></p>
<?php endif; ?>
<?php if ( $error !== '' ) : ?>
    <p class="grants-portal__error" role="alert"><?php echo esc_html( $error ); ?></p>
<?php endif; ?>

<h2><?php echo esc_html( sprintf( /* translators: %s: organisation */ __( 'Grant to %s', 'rotary-grants' ), $payee ) ); ?></h2>
<?php if ( $round ) : ?><p class="grants-portal__muted"><?php echo esc_html( $round->fund_name . ' — ' . $round->label ); ?></p><?php endif; ?>

<div class="grants-portal__pay-figures">
    <div><span><?php esc_html_e( 'Approved', 'rotary-grants' ); ?></span><strong><?php echo esc_html( $totals['approved'] === null ? '—' : Money::format_gbp( (int) $totals['approved'] ) ); ?></strong></div>
    <div><span><?php esc_html_e( 'Paid so far', 'rotary-grants' ); ?></span><strong><?php echo esc_html( Money::format_gbp( (int) $totals['net_paid'] ) ); ?></strong></div>
    <div class="is-owed"><span><?php esc_html_e( 'Still to pay', 'rotary-grants' ); ?></span><strong><?php echo esc_html( Money::format_gbp( max( 0, $owed ) ) ); ?></strong></div>
</div>

<?php if ( $award->status !== AwardService::APPROVED ) : ?>
    <p class="grants-portal__warning"><?php echo esc_html( sprintf( /* translators: %s: status */ __( 'This award is %s, so no payment should be made.', 'rotary-grants' ), strtolower( AwardService::status_label( $award->status ) ) ) ); ?></p>
<?php elseif ( $conditions && $owed > 0 ) : ?>
    <div class="grants-portal__warning">
        <p><strong><?php esc_html_e( 'Please don\'t pay yet.', 'rotary-grants' ); ?></strong> <?php esc_html_e( 'The committee set these conditions, which must be met before any money is paid:', 'rotary-grants' ); ?></p>
        <ul><?php foreach ( $conditions as $cnd ) : ?><li><?php echo esc_html( (string) $cnd->condition_text ); ?></li><?php endforeach; ?></ul>
        <p><?php esc_html_e( 'Once the grants coordinator ticks them as met, the payment form will appear here.', 'rotary-grants' ); ?></p>
    </div>
<?php elseif ( $owed <= 0 ) : ?>
    <p class="grants-portal__notice"><strong><?php esc_html_e( 'This grant has been paid in full.', 'rotary-grants' ); ?></strong> <?php esc_html_e( 'Nothing more to do.', 'rotary-grants' ); ?></p>
<?php endif; ?>

<?php if ( $can_record ) : ?>
    <section class="grants-portal__section grants-portal__pay-form" id="grants-pay">
        <h3><?php esc_html_e( 'Tell us you have paid', 'rotary-grants' ); ?></h3>
        <?php echo Visibility::note( 'grants_pay' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in Visibility::note() ?>
        <ol class="grants-portal__steps">
            <li><?php esc_html_e( 'Pay the organisation through the club\'s bank in the usual way. This page does not send any money.', 'rotary-grants' ); ?></li>
            <li><?php esc_html_e( 'Then fill in the boxes below and press the button, so the committee can see it has been paid.', 'rotary-grants' ); ?></li>
        </ol>
        <?php $form( 'record' ); ?>
            <input type="hidden" name="command_key" value="<?php echo esc_attr( $command_key ); ?>">
            <label class="grants-portal__field"><?php esc_html_e( 'How much did you pay? (£)', 'rotary-grants' ); ?>
                <input type="text" inputmode="decimal" name="amount" value="<?php echo esc_attr( $v( 'amount', Money::to_input( $owed ) ) ); ?>" required style="max-width:12rem">
                <span class="grants-portal__muted"><?php esc_html_e( 'The full amount still to pay is filled in for you. Only change it if you paid part of it.', 'rotary-grants' ); ?></span></label>
            <label class="grants-portal__field"><?php esc_html_e( 'When did you pay it?', 'rotary-grants' ); ?>
                <input type="date" name="paid_on" value="<?php echo esc_attr( $v( 'paid_on', wp_date( 'Y-m-d' ) ) ); ?>" max="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>" required style="max-width:12rem"></label>
            <fieldset class="grants-portal__field">
                <legend><?php esc_html_e( 'How did you pay?', 'rotary-grants' ); ?></legend>
                <?php foreach ( $methods as $m => $label ) : ?>
                    <label class="grants-portal__choice grants-portal__choice--big"><input type="radio" name="method" value="<?php echo esc_attr( $m ); ?>" <?php checked( $v( 'method', 'bank_transfer' ), $m ); ?>> <?php echo esc_html( $m === 'other' ? __( 'Another way', 'rotary-grants' ) : $label ); ?></label>
                <?php endforeach; ?>
                <label class="grants-portal__field"><?php esc_html_e( 'If another way, which?', 'rotary-grants' ); ?>
                    <input type="text" name="method_note" value="<?php echo esc_attr( $v( 'method_note' ) ); ?>"></label>
            </fieldset>
            <label class="grants-portal__field"><?php esc_html_e( 'Bank reference or cheque number (optional)', 'rotary-grants' ); ?>
                <input type="text" name="reference" value="<?php echo esc_attr( $v( 'reference' ) ); ?>">
                <span class="grants-portal__muted"><?php esc_html_e( 'Please don\'t type bank account numbers or sort codes anywhere on this page.', 'rotary-grants' ); ?></span></label>
            <label class="grants-portal__field"><?php esc_html_e( 'Anything else to note? (optional)', 'rotary-grants' ); ?>
                <textarea name="note" rows="2"><?php echo esc_textarea( $v( 'note' ) ); ?></textarea></label>
            <button type="submit" class="grants-portal__button grants-portal__button--primary grants-portal__button--big"><?php esc_html_e( 'Record this payment', 'rotary-grants' ); ?></button>
        </form>
    </section>
<?php endif; ?>

<section class="grants-portal__section">
    <h3><?php esc_html_e( 'Payments so far', 'rotary-grants' ); ?></h3>
    <?php if ( ! $ledger ) : ?>
        <p class="grants-portal__muted"><?php esc_html_e( 'Nothing has been paid on this grant yet.', 'rotary-grants' ); ?></p>
    <?php else : ?>
        <ul class="grants-portal__timeline">
            <?php foreach ( $ledger as $e ) : $is_pay = $e->entry_type === PaymentService::PAYMENT; ?>
                <li>
                    <?php if ( $is_pay ) : ?>
                        <strong><?php echo esc_html( Money::format_gbp( $e->amount_pence ) ); ?></strong>
                        <?php echo esc_html( sprintf(
                            /* translators: 1: date, 2: method, 3: who recorded it */
                            __( 'paid on %1$s by %2$s — recorded by %3$s', 'rotary-grants' ),
                            $day( $e->paid_on ),
                            $e->method === 'other' && $e->method_note !== '' ? $e->method_note : strtolower( $methods[ $e->method ] ?? $e->method ) . ( $e->method_note !== '' ? ' (' . $e->method_note . ')' : '' ),
                            (string) $e->actor_name
                        ) ); ?>
                        <?php if ( $e->reference !== '' ) : ?><br><span class="grants-portal__muted"><?php echo esc_html( sprintf( /* translators: %s: reference */ __( 'Reference: %s', 'rotary-grants' ), $e->reference ) ); ?></span><?php endif; ?>
                        <?php if ( (string) $e->note !== '' ) : ?><br><span class="grants-portal__muted"><?php echo esc_html( (string) $e->note ); ?></span><?php endif; ?>
                        <?php if ( $e->reversed_pence ) : ?><br><span class="grants-portal__muted"><?php echo esc_html( sprintf( /* translators: %s: amount */ __( '%s of this was later corrected (see below).', 'rotary-grants' ), Money::format_gbp( $e->reversed_pence ) ) ); ?></span><?php endif; ?>
                        <?php if ( $e->unreversed > 0 ) : ?>
                            <details class="grants-portal__correct"><summary><?php esc_html_e( 'Made a mistake with this payment?', 'rotary-grants' ); ?></summary>
                                <p class="grants-portal__muted"><?php esc_html_e( 'Nothing is deleted. A correction is added underneath, so the history stays accurate. If the amount was wrong, correct it here and then record the right payment again above.', 'rotary-grants' ); ?></p>
                                <?php $form( 'reverse' ); ?>
                                    <input type="hidden" name="payment_id" value="<?php echo esc_attr( (string) $e->id ); ?>">
                                    <input type="hidden" name="command_key" value="<?php echo esc_attr( bin2hex( random_bytes( 32 ) ) ); ?>">
                                    <label class="grants-portal__field"><?php esc_html_e( 'How much should be taken off? (£)', 'rotary-grants' ); ?>
                                        <input type="text" inputmode="decimal" name="amount" value="<?php echo esc_attr( Money::to_input( $e->unreversed ) ); ?>" required style="max-width:12rem"></label>
                                    <label class="grants-portal__field"><?php esc_html_e( 'What went wrong?', 'rotary-grants' ); ?>
                                        <input type="text" name="reason" required placeholder="<?php esc_attr_e( 'e.g. entered twice, or should have been £800', 'rotary-grants' ); ?>"></label>
                                    <input type="hidden" name="paid_on" value="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>">
                                    <label class="grants-portal__choice"><input type="checkbox" name="refund_received" value="1"> <?php esc_html_e( 'The organisation actually paid money back to the club', 'rotary-grants' ); ?></label>
                                    <button type="submit" class="grants-portal__button"><?php esc_html_e( 'Record correction', 'rotary-grants' ); ?></button>
                                </form>
                            </details>
                        <?php endif; ?>
                    <?php else : ?>
                        <strong>−<?php echo esc_html( Money::format_gbp( $e->amount_pence ) ); ?></strong>
                        <?php echo esc_html( sprintf(
                            /* translators: 1: date, 2: who */
                            __( 'correction on %1$s by %2$s', 'rotary-grants' ),
                            $day( $e->paid_on ),
                            (string) $e->actor_name
                        ) ); ?>
                        <br><span class="grants-portal__muted"><?php echo esc_html( (string) $e->note ); ?> · <?php echo (int) $e->refund_received ? esc_html__( 'money was returned to the club', 'rotary-grants' ) : esc_html__( 'no money returned — record correction only', 'rotary-grants' ); ?></span>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<?php if ( $is_committee && $app ) : ?>
    <p><a href="<?php echo esc_url( add_query_arg( [ 'view' => 'application', 'id' => $app->id ], $base ) ); ?>"><?php esc_html_e( 'See the application', 'rotary-grants' ); ?></a></p>
<?php endif; ?>
<p><a href="<?php echo esc_url( $base . '#grants-to-pay' ); ?>">&larr; <?php esc_html_e( 'Back to payments to make', 'rotary-grants' ); ?></a></p>
