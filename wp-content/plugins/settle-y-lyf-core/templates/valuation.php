<?php
/**
 * Valuation estimator.
 *
 * @package SettleYLyf
 * @var array|null $input
 * @var array|null $result
 */

defined( 'ABSPATH' ) || exit;

$in   = $input ? $input : array(
	'industry' => '',
	'revenue'  => '',
	'profit'   => '',
	'growth'   => '',
	'assets'   => '',
);
$note = trim( (string) syl_setting( 'valuation_note' ) );
$note = $note ? $note : __( 'Indicative only. This range uses typical industry multiples and the figures you entered. It is not a valuation report and must not be relied on for a transaction, tax or legal purpose. A full report is prepared by an IBBI-registered valuer.', 'settle-y-lyf' );
$buy  = syl_valuation_report_url();
?>
<div class="syl syl-valuation">
	<?php echo syl_notice_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in function. ?>
	<form method="get" action="<?php echo esc_url( strtok( syl_current_url(), '?' ) ); ?>#syl-estimate" class="syl-form syl-card">
		<input type="hidden" name="syl_val" value="1">
		<div class="syl-cols">
			<div class="syl-field"><label for="syl-v-ind"><?php esc_html_e( 'Industry', 'settle-y-lyf' ); ?></label><select id="syl-v-ind" name="industry" required><?php echo syl_options( syl_industry_options(), $in['industry'], __( 'Choose…', 'settle-y-lyf' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></select></div>
			<div class="syl-field"><label for="syl-v-rev"><?php esc_html_e( 'Revenue last year (₹)', 'settle-y-lyf' ); ?></label><input id="syl-v-rev" name="revenue" type="number" min="0" step="1" inputmode="numeric" required value="<?php echo esc_attr( $in['revenue'] ); ?>"></div>
			<div class="syl-field"><label for="syl-v-pro"><?php esc_html_e( 'Profit before tax last year (₹)', 'settle-y-lyf' ); ?></label><input id="syl-v-pro" name="profit" type="number" step="1" inputmode="numeric" required value="<?php echo esc_attr( $in['profit'] ); ?>"><small class="syl-help"><?php esc_html_e( 'Enter a minus figure for a loss.', 'settle-y-lyf' ); ?></small></div>
			<div class="syl-field"><label for="syl-v-gro"><?php esc_html_e( 'Revenue growth last year (%)', 'settle-y-lyf' ); ?></label><input id="syl-v-gro" name="growth" type="number" step="0.1" min="-100" max="1000" value="<?php echo esc_attr( $in['growth'] ); ?>"></div>
			<div class="syl-field"><label for="syl-v-ast"><?php esc_html_e( 'Net assets (₹, optional)', 'settle-y-lyf' ); ?></label><input id="syl-v-ast" name="assets" type="number" min="0" step="1" inputmode="numeric" value="<?php echo esc_attr( $in['assets'] ); ?>"></div>
		</div>
		<button type="submit" class="syl-btn"><?php esc_html_e( 'Estimate value', 'settle-y-lyf' ); ?></button>
	</form>

	<?php if ( $result ) : ?>
		<div class="syl-card syl-estimate" id="syl-estimate" aria-live="polite">
			<p class="syl-meta"><?php esc_html_e( 'Indicative range', 'settle-y-lyf' ); ?></p>
			<p class="syl-estimate__range">
				<?php if ( $result['high'] > 0 ) : ?>
					<?php echo esc_html( syl_money( $result['low'], true, '₹0' ) . ' – ' . syl_money( $result['high'], true ) ); ?>
				<?php else : ?>
					<?php esc_html_e( 'We need more information to estimate this business.', 'settle-y-lyf' ); ?>
				<?php endif; ?>
			</p>
			<p class="syl-disclaimer"><?php if ( 0 !== strpos( $note, __( 'Indicative only', 'settle-y-lyf' ) ) ) : ?><strong><?php esc_html_e( 'Indicative only.', 'settle-y-lyf' ); ?></strong> <?php endif; ?><?php echo esc_html( $note ); ?></p>
			<div class="syl-estimate__actions">
				<?php if ( $buy ) : ?>
					<a class="syl-btn syl-btn--accent" href="<?php echo esc_url( $buy ); ?>"><?php esc_html_e( 'Get a full valuation report', 'settle-y-lyf' ); ?></a>
				<?php endif; ?>
				<a class="syl-btn syl-btn--ghost" href="<?php echo esc_url( syl_page_url( 'sell' ) ); ?>"><?php esc_html_e( 'List my business', 'settle-y-lyf' ); ?></a>
			</div>
		</div>
		<div class="syl-card">
			<?php
			echo syl_shortcode_lead_form( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				array(
					'type'   => $buy ? 'valuation' : 'valuation_report',
					'title'  => __( 'Talk to a valuer', 'settle-y-lyf' ),
					'intro'  => __( 'We will send you this estimate and explain what a full report includes.', 'settle-y-lyf' ),
					'button' => __( 'Send me details', 'settle-y-lyf' ),
					'fields' => 'city',
					'extra'  => array(
						'industry'       => $in['industry'],
						'revenue'        => $in['revenue'],
						'profit'         => $in['profit'],
						'growth'         => $in['growth'],
						'assets'         => $in['assets'],
						'estimate_low'   => $result['low'],
						'estimate_high'  => $result['high'],
					),
				)
			);
			?>
		</div>
	<?php endif; ?>
</div>
