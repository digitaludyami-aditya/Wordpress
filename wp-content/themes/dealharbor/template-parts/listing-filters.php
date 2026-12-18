<?php
/**
 * Sidebar filters for the listings archive.
 *
 * @package DealHarbor
 */

$dh_f          = dh_filters();
$dh_industries = dh_terms( 'industry', array( 'hide_empty' => true ) );
$dh_locations  = dh_terms( 'business_location', array( 'hide_empty' => true ) );
$dh_prices     = bm_price_options();
$dh_cashflows  = array();
foreach ( bm_amount_steps( 'earnings' ) as $dh_value => $dh_label ) {
	$dh_cashflows[ $dh_value ] = $dh_label . '+';
}
?>
<form class="filters" method="get" action="<?php echo esc_url( bm_archive_url() ); ?>" role="search" aria-label="<?php esc_attr_e( 'Filter businesses', 'dealharbor' ); ?>">
	<div class="filters__head">
		<h2 class="filters__title"><?php esc_html_e( 'Filters', 'dealharbor' ); ?></h2>
		<a class="filters__reset" href="<?php echo esc_url( bm_archive_url() ); ?>"><?php esc_html_e( 'Reset', 'dealharbor' ); ?></a>
	</div>

	<div class="field">
		<label for="f-keyword"><?php esc_html_e( 'Keyword', 'dealharbor' ); ?></label>
		<input id="f-keyword" type="search" name="keyword" value="<?php echo esc_attr( $dh_f['keyword'] ); ?>" placeholder="<?php esc_attr_e( 'e.g. café, SaaS, school', 'dealharbor' ); ?>">
	</div>

	<div class="field">
		<label for="f-industry"><?php esc_html_e( 'Industry', 'dealharbor' ); ?></label>
		<select id="f-industry" name="bm_industry">
			<option value=""><?php esc_html_e( 'All industries', 'dealharbor' ); ?></option>
			<?php foreach ( $dh_industries as $term ) : ?>
				<option value="<?php echo esc_attr( $term->slug ); ?>" <?php selected( $dh_f['industry'], $term->slug ); ?>><?php echo esc_html( $term->name ); ?> (<?php echo (int) $term->count; ?>)</option>
			<?php endforeach; ?>
		</select>
	</div>

	<div class="field">
		<label for="f-location"><?php esc_html_e( 'Location', 'dealharbor' ); ?></label>
		<select id="f-location" name="bm_location">
			<option value=""><?php esc_html_e( 'Anywhere', 'dealharbor' ); ?></option>
			<?php foreach ( $dh_locations as $term ) : ?>
				<option value="<?php echo esc_attr( $term->slug ); ?>" <?php selected( $dh_f['location'], $term->slug ); ?>><?php echo esc_html( $term->name ); ?></option>
			<?php endforeach; ?>
		</select>
	</div>

	<div class="field">
		<label for="f-deal"><?php esc_html_e( 'Deal type', 'dealharbor' ); ?></label>
		<select id="f-deal" name="deal">
			<option value=""><?php esc_html_e( 'Any deal type', 'dealharbor' ); ?></option>
			<?php foreach ( bm_deal_types() as $value => $label ) : ?>
				<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $dh_f['deal'], $value ); ?>><?php echo esc_html( $label ); ?></option>
			<?php endforeach; ?>
		</select>
	</div>

	<fieldset class="field field--pair">
		<legend><?php esc_html_e( 'Asking price', 'dealharbor' ); ?></legend>
		<label class="screen-reader-text" for="f-min-price"><?php esc_html_e( 'Minimum price', 'dealharbor' ); ?></label>
		<select id="f-min-price" name="min_price">
			<option value=""><?php esc_html_e( 'No min', 'dealharbor' ); ?></option>
			<?php foreach ( $dh_prices as $value => $label ) : ?>
				<option value="<?php echo (int) $value; ?>" <?php selected( $dh_f['min_price'], $value ); ?>><?php echo esc_html( $label ); ?></option>
			<?php endforeach; ?>
		</select>
		<span aria-hidden="true">–</span>
		<label class="screen-reader-text" for="f-max-price"><?php esc_html_e( 'Maximum price', 'dealharbor' ); ?></label>
		<select id="f-max-price" name="max_price">
			<option value=""><?php esc_html_e( 'No max', 'dealharbor' ); ?></option>
			<?php foreach ( $dh_prices as $value => $label ) : ?>
				<option value="<?php echo (int) $value; ?>" <?php selected( $dh_f['max_price'], $value ); ?>><?php echo esc_html( $label ); ?></option>
			<?php endforeach; ?>
		</select>
	</fieldset>

	<div class="field">
		<label for="f-cashflow"><?php esc_html_e( 'Minimum net profit', 'dealharbor' ); ?></label>
		<select id="f-cashflow" name="min_cashflow">
			<option value=""><?php esc_html_e( 'Any', 'dealharbor' ); ?></option>
			<?php foreach ( $dh_cashflows as $value => $label ) : ?>
				<option value="<?php echo (int) $value; ?>" <?php selected( $dh_f['min_cashflow'], $value ); ?>><?php echo esc_html( $label ); ?></option>
			<?php endforeach; ?>
		</select>
	</div>

	<div class="field">
		<label for="f-status"><?php esc_html_e( 'Availability', 'dealharbor' ); ?></label>
		<select id="f-status" name="bm_status">
			<option value="available" <?php selected( $dh_f['status'], 'available' ); ?>><?php esc_html_e( 'For sale & under offer', 'dealharbor' ); ?></option>
			<option value="sold" <?php selected( $dh_f['status'], 'sold' ); ?>><?php esc_html_e( 'Recently sold', 'dealharbor' ); ?></option>
			<option value="all" <?php selected( $dh_f['status'], 'all' ); ?>><?php esc_html_e( 'All listings', 'dealharbor' ); ?></option>
		</select>
	</div>

	<label class="check">
		<input type="checkbox" name="financing" value="1" <?php checked( $dh_f['financing'], 1 ); ?>>
		<span><?php esc_html_e( 'Deferred payment possible', 'dealharbor' ); ?></span>
	</label>

	<input type="hidden" name="sort" value="<?php echo esc_attr( $dh_f['sort'] ); ?>">
	<button class="btn btn--primary btn--block" type="submit"><?php esc_html_e( 'Show businesses', 'dealharbor' ); ?></button>
</form>
