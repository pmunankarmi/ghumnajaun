<?php
/** Destination: eat and stay. @package Ghumnajaun */
defined( 'ABSPATH' ) || exit;

$destination_id = get_the_ID();
$section_state = gj_destination_sections( $destination_id );
$show_business_form = gj_business_section_available( $destination_id );
$business_groups = $args['business_groups'] ?? gj_destination_businesses( $destination_id );
$has_businesses = ! empty( $business_groups['free'] ) || ! empty( $business_groups['featured'] );
if ( ! $section_state['eat'] && ! $show_business_form && ! $has_businesses ) { return; }
// Optional heading override for this destination.
$eat_stay_heading = get_field( 'eat_stay_heading', $destination_id ) ?: __( 'Eat & stay', 'ghumnajaun' );
$venues = $section_state['venues'];
$name = gj_canonical_title( $destination_id );
$stays = array();

foreach ( $venues as $venue ) {
	if ( ( $venue['venue_kind'] ?? 'meal' ) === 'stay' ) {
		$stays[] = $venue;
	}
}
?>
<section aria-labelledby="gj-eat-title" id="gj-eat">
			<h2 id="gj-eat-title"><?php echo esc_html( $eat_stay_heading ); ?></h2>
			<?php if ( gj_destination_has_content( get_field( 'meal_note', $destination_id ) ) ) : ?>
			<p class="trip-section-note" data-trip-meal-note="">
				<?php echo esc_html( get_field( 'meal_note', $destination_id ) ); ?>
			</p>
			<?php endif; ?>
			<?php if ( count( $venues ) > count( $stays ) ) : ?>
			<div class="trip-meals" data-trip-meals=""><?php
foreach ( $venues as $meal ) :
	if ( ( $meal['venue_kind'] ?? 'meal' ) === 'stay' ) {
		continue;
	} ?>
				<article class="trip-card">
					<p class="eyebrow"><?php echo wp_kses_post( $meal['venue_stage'] ?: __( 'Nearby', 'ghumnajaun' ) ); ?></p>
					<h3><?php echo esc_html( $meal['venue_title'] ); ?></h3>
					<p><?php echo esc_html( $meal['venue_description'] ); ?></p>
		<?php $links = $meal['venue_links'] ?? array();
	$links = array_values( array_filter( (array) $links, static function ( $link ) { return ! empty( $link['venue_link_url'] ) && esc_url( $link['venue_link_url'] ); } ) );

	if ( ! $links && ! empty( $meal['venue_url'] ) && esc_url( $meal['venue_url'] ) ) {
		$links[] = array( 'venue_link_label' => __( 'Visit website', 'ghumnajaun' ), 'venue_link_url' => $meal['venue_url'] );
	}

	if ( $links ) : ?><div class="trip-text-links">
	<?php foreach ( $links as $link ) : ?>
						<a href="<?php echo esc_url( $link['venue_link_url'] ); ?>" target="_blank" rel="noopener">
			<?php echo wp_kses_post( $link['venue_link_label'] ); ?> ↗
						</a>
		<?php endforeach; ?>
					</div><?php endif; ?>
				</article>
<?php endforeach; ?>
			</div>
			<?php endif; ?>
			<div class="trip-overnight">
				<?php if ( $stays ) : ?>
				<h3><?php esc_html_e( 'Stay nearby', 'ghumnajaun' ); ?></h3>
				<ul class="trip-stays" data-trip-stays="">
					<?php
foreach ( $stays as $stay ) :
	$stay_url = esc_url( $stay['venue_url'] ?? '' ); ?>
					<li<?php if ( ! $stay_url ) : ?> class="trip-stay-editorial"<?php endif; ?>>
						<strong><?php echo esc_html( $stay['venue_title'] ); ?></strong>
						<span><?php echo esc_html( $stay['venue_description'] ); ?></span>
						<?php if ( $stay_url ) : ?><a href="<?php echo $stay_url; ?>" target="_blank" rel="noopener">
		<?php echo wp_kses_post( $stay['venue_links'][0]['venue_link_label'] ?? __( 'Hotel website', 'ghumnajaun' ) ); ?> ↗
						</a><?php endif; ?>
					</li>
<?php endforeach; ?>

				</ul>
<?php endif; ?>
				<div class="guide-links" data-trip-food-links="">
					<?php
foreach ( array( 'Restaurants' => __( 'Find nearby restaurants', 'ghumnajaun' ), 'Hotels' => __( 'Find nearby stays', 'ghumnajaun' ) ) as $kind => $label ) : ?>
					<a
	class="page-link"
	href="<?php echo esc_url( 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( $kind . ' near ' . $name ) ); ?>"
	target="_blank"
	rel="noopener"
>
	<?php echo esc_html( $label ); ?> ↗
					</a>
<?php endforeach; ?>

				</div>
			</div>
			<?php if ( $has_businesses ) {
				get_template_part( 'template-parts/destination/business-listings', null, array( 'groups' => $business_groups ) );
			}
			if ( $show_business_form ) {
				get_template_part( 'template-parts/destination/business-request' );
			} ?>
		</section>
