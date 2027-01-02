<?php
/**
 * Listings: filters, results, pagination, save search.
 *
 * @package SettleYLyf
 * @var WP_Query $query
 * @var array    $filters
 * @var array    $fixed
 * @var int      $paged
 * @var bool     $show_search
 */

defined( 'ABSPATH' ) || exit;

$base = remove_query_arg( array( 'pg', 'syl_notice' ) );
?>
<div class="syl syl-listings">
	<?php echo syl_notice_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	<?php echo syl_form_error_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	<?php if ( $show_search ) : ?>
		<form class="syl-filters" method="get" action="<?php echo esc_url( strtok( $base, '?' ) ); ?>">
			<div class="syl-filters__row">
				<div class="syl-field syl-field--grow">
					<label for="syl-f-q"><?php esc_html_e( 'Keyword', 'settle-y-lyf' ); ?></label>
					<input id="syl-f-q" type="search" name="q" value="<?php echo esc_attr( isset( $filters['q'] ) ? $filters['q'] : '' ); ?>" placeholder="<?php esc_attr_e( 'e.g. bakery, CNC, SaaS', 'settle-y-lyf' ); ?>">
				</div>
				<?php if ( empty( $fixed['industry'] ) ) : ?>
					<div class="syl-field">
						<label for="syl-f-industry"><?php esc_html_e( 'Industry', 'settle-y-lyf' ); ?></label>
						<select id="syl-f-industry" name="industry"><?php echo syl_options( syl_industry_options(), isset( $filters['industry'] ) ? $filters['industry'] : '', __( 'Any', 'settle-y-lyf' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></select>
					</div>
				<?php endif; ?>
				<?php if ( empty( $fixed['city'] ) ) : ?>
					<div class="syl-field">
						<label for="syl-f-city"><?php esc_html_e( 'City', 'settle-y-lyf' ); ?></label>
						<select id="syl-f-city" name="city"><?php echo syl_options( syl_location_options(), isset( $filters['city'] ) ? $filters['city'] : '', __( 'Any', 'settle-y-lyf' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></select>
					</div>
				<?php endif; ?>
			</div>
			<details class="syl-more-filters"<?php echo array_intersect_key( $filters, array_flip( array( 'deal_type', 'price_min', 'price_max', 'revenue_min', 'profit_min' ) ) ) ? ' open' : ''; ?>>
				<summary><?php esc_html_e( 'More filters', 'settle-y-lyf' ); ?></summary>
				<div class="syl-filters__row">
					<div class="syl-field">
						<label for="syl-f-pmin"><?php esc_html_e( 'Price from', 'settle-y-lyf' ); ?></label>
						<select id="syl-f-pmin" name="price_min"><?php echo syl_options( syl_price_steps(), isset( $filters['price_min'] ) ? $filters['price_min'] : '', __( 'Any', 'settle-y-lyf' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></select>
					</div>
					<div class="syl-field">
						<label for="syl-f-pmax"><?php esc_html_e( 'Price up to', 'settle-y-lyf' ); ?></label>
						<select id="syl-f-pmax" name="price_max"><?php echo syl_options( syl_price_steps(), isset( $filters['price_max'] ) ? $filters['price_max'] : '', __( 'Any', 'settle-y-lyf' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></select>
					</div>
					<div class="syl-field">
						<label for="syl-f-rev"><?php esc_html_e( 'Revenue at least', 'settle-y-lyf' ); ?></label>
						<select id="syl-f-rev" name="revenue_min"><?php echo syl_options( wp_list_pluck( syl_revenue_bands(), 'label' ), isset( $filters['revenue_min'] ) ? $filters['revenue_min'] : '', __( 'Any', 'settle-y-lyf' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></select>
					</div>
					<div class="syl-field">
						<label for="syl-f-profit"><?php esc_html_e( 'Profit at least', 'settle-y-lyf' ); ?></label>
						<select id="syl-f-profit" name="profit_min"><?php echo syl_options( wp_list_pluck( syl_profit_bands(), 'label' ), isset( $filters['profit_min'] ) ? $filters['profit_min'] : '', __( 'Any', 'settle-y-lyf' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></select>
					</div>
					<div class="syl-field">
						<label for="syl-f-deal"><?php esc_html_e( 'Deal type', 'settle-y-lyf' ); ?></label>
						<select id="syl-f-deal" name="deal_type"><?php echo syl_options( syl_deal_types(), isset( $filters['deal_type'] ) ? $filters['deal_type'] : '', __( 'Any', 'settle-y-lyf' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></select>
					</div>
				</div>
			</details>
			<div class="syl-filters__actions">
				<button type="submit" class="syl-btn"><?php esc_html_e( 'Search', 'settle-y-lyf' ); ?></button>
				<?php if ( array_diff_key( $filters, $fixed ) ) : ?>
					<a class="syl-link" href="<?php echo esc_url( strtok( $base, '?' ) ); ?>"><?php esc_html_e( 'Clear', 'settle-y-lyf' ); ?></a>
				<?php endif; ?>
			</div>
		</form>
	<?php endif; ?>

	<div class="syl-results-head">
		<p class="syl-count" aria-live="polite">
			<?php
			/* translators: 1: count, 2: description */
			echo esc_html( sprintf( _n( '%1$d business – %2$s', '%1$d businesses – %2$s', $query->found_posts, 'settle-y-lyf' ), $query->found_posts, syl_describe_filters( $filters ) ) );
			?>
		</p>
		<form method="get" class="syl-sort">
			<?php foreach ( $filters as $key => $value ) : ?>
				<?php if ( 'sort' !== $key ) : ?>
					<input type="hidden" name="<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( $value ); ?>">
				<?php endif; ?>
			<?php endforeach; ?>
			<label for="syl-sort"><?php esc_html_e( 'Sort', 'settle-y-lyf' ); ?></label>
			<select id="syl-sort" name="sort" data-syl-autosubmit><?php echo syl_options( syl_sort_options(), isset( $filters['sort'] ) ? $filters['sort'] : 'newest' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></select>
			<noscript><button type="submit" class="syl-btn syl-btn--small"><?php esc_html_e( 'Sort', 'settle-y-lyf' ); ?></button></noscript>
		</form>
	</div>

	<?php if ( $query->have_posts() ) : ?>
		<div class="syl-grid">
			<?php foreach ( $query->posts as $post ) : ?>
				<?php echo syl_render( 'listing-card.php', array( 'listing_id' => $post->ID ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php endforeach; ?>
		</div>
		<?php if ( $query->max_num_pages > 1 ) : ?>
			<nav class="syl-pagination" aria-label="<?php esc_attr_e( 'Pages', 'settle-y-lyf' ); ?>">
				<?php
				echo wp_kses_post(
					paginate_links(
						array(
							'base'      => add_query_arg( 'pg', '%#%', $base ),
							'format'    => '',
							'current'   => $paged,
							'total'     => $query->max_num_pages,
							'prev_text' => __( '← Previous', 'settle-y-lyf' ),
							'next_text' => __( 'Next →', 'settle-y-lyf' ),
						)
					)
				);
				?>
			</nav>
		<?php endif; ?>
	<?php elseif ( ! wp_count_posts( 'business_listing' )->publish ) : ?>
		<div class="syl-card syl-empty first">
			<p><?php esc_html_e( 'No businesses are listed yet. Yours could be the first.', 'settle-y-lyf' ); ?></p>
			<a class="syl-btn" href="<?php echo esc_url( syl_page_url( 'sell' ) ); ?>"><?php esc_html_e( 'List your business', 'settle-y-lyf' ); ?></a>
		</div>
	<?php else : ?>
		<div class="syl-card syl-empty">
			<p><?php esc_html_e( 'No businesses match these filters right now.', 'settle-y-lyf' ); ?></p>
		</div>
	<?php endif; ?>

	<div class="syl-card syl-alert-box">
		<div>
			<h3><?php esc_html_e( 'Get new matches by email', 'settle-y-lyf' ); ?></h3>
			<p><?php esc_html_e( 'Save this search and we will tell you as soon as a matching business is listed.', 'settle-y-lyf' ); ?></p>
		</div>
		<?php if ( is_user_logged_in() ) : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'syl_save_search', '_syl_nonce' ); ?>
				<input type="hidden" name="action" value="syl_save_search">
				<input type="hidden" name="syl_filters" value="<?php echo esc_attr( wp_json_encode( $filters ) ); ?>">
				<button type="submit" class="syl-btn syl-btn--accent"><?php esc_html_e( 'Save search and alert me', 'settle-y-lyf' ); ?></button>
			</form>
		<?php else : ?>
			<a class="syl-btn syl-btn--accent" href="<?php echo esc_url( syl_register_url( syl_current_url(), 'buyer' ) ); ?>"><?php esc_html_e( 'Sign up free to get alerts', 'settle-y-lyf' ); ?></a>
		<?php endif; ?>
	</div>
</div>
