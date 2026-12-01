<?php
/**
 * Portal template — the member's rounds, and payments to make for the treasurer.
 *
 * Available variables: common portal vars (see _nav.php; also $is_committee bool, $can_pay bool) plus
 *   $rounds list<array{round: object, total: int, undeclared: int, reviewed: int, open: int}>  ([] unless committee)
 *   $to_pay list<array{award: object, name: string, round: string, totals: array, open_conditions: int}>  ([] unless $can_pay)
 */
defined( 'ABSPATH' ) || exit;

use Rotary\Grants\Services\PaymentService;
use Rotary\Grants\Services\RoundStatus;
use Rotary\Grants\Support\Money;
use Rotary\Grants\Support\Visibility;
use Rotary\Grants\Support\SiteTime;

$crumbs = [];
include __DIR__ . '/_nav.php';
?>
<?php if ( $can_pay ) : ?>
    <section class="grants-portal__section grants-portal__to-pay" id="grants-to-pay">
        <h2><?php esc_html_e( 'Payments to make', 'rotary-grants' ); ?></h2>
        <?php echo Visibility::note( 'grants_pay' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in Visibility::note() ?>
        <?php if ( ! $to_pay ) : ?>
            <p><?php esc_html_e( 'Nothing to pay at the moment. Every approved grant has been paid.', 'rotary-grants' ); ?></p>
        <?php else : ?>
            <p class="grants-portal__muted"><?php esc_html_e( 'Grants the committee has approved that still need paying. After you have paid one through the club\'s bank, press its button to record it.', 'rotary-grants' ); ?></p>
            <div class="grants-portal__table-wrap"><table class="grants-portal__table">
                <thead><tr>
                    <th scope="col"><?php esc_html_e( 'Organisation', 'rotary-grants' ); ?></th>
                    <th scope="col" class="num"><?php esc_html_e( 'Still to pay', 'rotary-grants' ); ?></th>
                    <th scope="col"><?php esc_html_e( 'Status', 'rotary-grants' ); ?></th>
                    <th scope="col"><span class="screen-reader-text"><?php esc_html_e( 'Action', 'rotary-grants' ); ?></span></th>
                </tr></thead>
                <tbody>
                <?php foreach ( $to_pay as $p ) : $url = add_query_arg( [ 'view' => 'pay', 'award' => $p['award']->id ], $base ); ?>
                    <tr>
                        <td><strong><?php echo esc_html( $p['name'] ); ?></strong><br><span class="grants-portal__muted"><?php echo esc_html( $p['round'] ); ?></span></td>
                        <td class="num"><strong><?php echo esc_html( Money::format_gbp( (int) $p['totals']['outstanding'] ) ); ?></strong></td>
                        <td><?php if ( $p['open_conditions'] ) : ?>
                                <span class="grants-portal__tag grants-portal__tag--todo"><?php esc_html_e( 'Not yet — waiting for conditions', 'rotary-grants' ); ?></span>
                            <?php elseif ( $p['totals']['progress'] === PaymentService::PART_PAID ) : ?>
                                <span class="grants-portal__tag grants-portal__tag--todo"><?php echo esc_html( sprintf( /* translators: %s: amount */ __( 'Part paid (%s so far)', 'rotary-grants' ), Money::format_gbp( (int) $p['totals']['net_paid'] ) ) ); ?></span>
                            <?php else : ?>
                                <span class="grants-portal__tag grants-portal__tag--done"><?php esc_html_e( 'Ready to pay', 'rotary-grants' ); ?></span>
                            <?php endif; ?></td>
                        <td><a class="grants-portal__button<?php echo $p['open_conditions'] ? '' : ' grants-portal__button--primary'; ?>" href="<?php echo esc_url( $url ); ?>"><?php echo $p['open_conditions'] ? esc_html__( 'View', 'rotary-grants' ) : esc_html__( 'Record payment', 'rotary-grants' ); ?></a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php endif; ?>
    </section>
<?php endif; ?>
<?php if ( ! $is_committee ) { return; } ?>
<h2><?php esc_html_e( 'Funding rounds', 'rotary-grants' ); ?></h2>
<?php if ( ! $rounds ) : ?>
    <p><?php esc_html_e( 'There are no funding rounds to review at the moment.', 'rotary-grants' ); ?></p>
<?php endif; ?>
<div class="grants-portal__cards">
    <?php foreach ( $rounds as $r ) : $round = $r['round']; ?>
        <section class="grants-portal__card">
            <h3><a href="<?php echo esc_url( add_query_arg( [ 'view' => 'round', 'round' => $round->id ], $base ) ); ?>"><?php echo esc_html( $round->fund_name . ' — ' . $round->label ); ?></a></h3>
            <p class="grants-portal__muted"><?php echo esc_html( RoundStatus::label( $round->status ) . ' · ' . sprintf( /* translators: %s: date */ __( 'closes %s', 'rotary-grants' ), SiteTime::display( $round->closes_at ) ) ); ?></p>
            <ul>
                <li><?php echo esc_html( sprintf( /* translators: %d: count */ _n( '%d application', '%d applications', $r['total'], 'rotary-grants' ), $r['total'] ) ); ?></li>
                <li><?php echo esc_html( sprintf( /* translators: %d: count */ __( '%d reviewed by you', 'rotary-grants' ), $r['reviewed'] ) ); ?></li>
                <?php if ( $r['undeclared'] ) : ?>
                    <li class="grants-portal__attention"><a href="<?php echo esc_url( add_query_arg( [ 'view' => 'declare', 'round' => $round->id ], $base ) ); ?>"><?php echo esc_html( sprintf( /* translators: %d: count */ _n( '%d needs your conflict-of-interest declaration', '%d need your conflict-of-interest declaration', $r['undeclared'], 'rotary-grants' ), $r['undeclared'] ) ); ?></a></li>
                <?php endif; ?>
            </ul>
        </section>
    <?php endforeach; ?>
</div>
