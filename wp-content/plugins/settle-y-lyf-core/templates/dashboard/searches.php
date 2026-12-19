<?php
/**
 * Buyer: saved searches (email alerts).
 *
 * @package SettleYLyf
 * @var int $user_id
 */

defined( 'ABSPATH' ) || exit;

$searches = syl_user_searches( $user_id );
?>
<h2><?php esc_html_e( 'Search alerts', 'settle-y-lyf' ); ?></h2>
<p class="syl-help"><?php esc_html_e( 'We email you when a new business matches one of these searches.', 'settle-y-lyf' ); ?></p>
<?php if ( ! $searches ) : ?>
	<div class="syl-card">
		<p><?php esc_html_e( 'You have no search alerts. Search for businesses and choose "Email me new matches".', 'settle-y-lyf' ); ?></p>
		<a class="syl-btn" href="<?php echo esc_url( syl_page_url( 'listings' ) ); ?>"><?php esc_html_e( 'Search businesses', 'settle-y-lyf' ); ?></a>
	</div>
<?php endif; ?>
<?php foreach ( $searches as $search ) : ?>
	<?php $filters = syl_clean_filters( (array) json_decode( (string) $search->query, true ) ); ?>
	<article class="syl-card syl-row-card">
		<div class="syl-row-card__main">
			<h3><?php echo esc_html( $search->name ? $search->name : syl_describe_filters( $filters ) ); ?></h3>
			<p class="syl-small"><?php echo esc_html( syl_describe_filters( $filters ) ); ?> · <?php echo esc_html( sprintf( /* translators: %s: date */ __( 'Saved %s', 'settle-y-lyf' ), syl_date( $search->created_at, get_option( 'date_format' ) ) ) ); ?></p>
		</div>
		<div class="syl-row-card__actions">
			<a class="syl-btn syl-btn--small syl-btn--ghost" href="<?php echo esc_url( add_query_arg( array_filter( $filters ), syl_page_url( 'listings' ) ) ); ?>"><?php esc_html_e( 'See results', 'settle-y-lyf' ); ?></a>
			<?php echo syl_button_form( 'syl_delete_search', array( 'syl_search_id' => $search->id ), __( 'Delete', 'settle-y-lyf' ), 'syl-btn syl-btn--small syl-btn--ghost' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</div>
	</article>
<?php endforeach; ?>
