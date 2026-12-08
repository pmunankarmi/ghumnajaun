<?php
/** Destination: plan your visit. @package Ghumnajaun */
defined( 'ABSPATH' ) || exit;

$destination_id = get_the_ID();
// Optional heading override for this destination.
$transport_heading = get_field( 'transport_heading', $destination_id ) ?: __( 'Getting there', 'ghumnajaun' );
// Optional heading override for this destination.
$visit_heading = get_field( 'visit_heading', $destination_id ) ?: __( 'Plan your visit', 'ghumnajaun' );
$name = gj_canonical_title( $destination_id );
$address = get_field( 'address', $destination_id ) ?: $name;
$map_url = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( $address );
?>
<section aria-labelledby="gj-visit-title" id="gj-visit">
			<h2 id="gj-visit-title"><?php echo esc_html( $visit_heading ); ?></h2>
			<div class="trip-section-grid" data-trip-visit="">
				<?php
// Raw read preserves the existing card layout stored in this WYSIWYG field.
$visit_notes = get_field( 'visit_notes', $destination_id, false );

if ( gj_is_nepali() ) {
	$visit_notes = get_field( 'visit_notes_ne', $destination_id, false ) ?: $visit_notes;
}

if ( str_contains( $visit_notes ?: '', 'trip-card' ) ) :
	echo gj_rich_layout( $visit_notes );
else : ?>
				<div class="trip-card">
					<h3><?php esc_html_e( 'Before you go', 'ghumnajaun' ); ?></h3>
    <?php echo wp_kses_post( wpautop( $visit_notes ?: '' ) ); ?>
				</div>
<?php
$facilities = get_field( 'facilities', $destination_id );

	if ( $facilities ) : ?>
				<div class="trip-card">
					<h3><?php esc_html_e( 'Facilities and accessibility', 'ghumnajaun' ); ?></h3>
					<p><?php echo esc_html( $facilities ); ?></p>
				</div>
<?php endif;
endif; ?>

			</div>
		</section>
		<section aria-labelledby="gj-getting-title" id="gj-getting">
			<h2 id="gj-getting-title"><?php echo esc_html( $transport_heading ); ?></h2>
			<div class="trip-section-grid trip-getting-grid">
				<div class="trip-card trip-transport" data-trip-transport="">
					<?php
foreach ( array( 'bus' => __( 'By bus', 'ghumnajaun' ), 'car' => __( 'By car', 'ghumnajaun' ) ) as $field_name => $label ) : ?>
					<div>
						<h3><?php echo esc_html( $label ); ?></h3>
    <?php echo wp_kses_post( gj_transport_html( get_field( $field_name, $destination_id ) ?: '' ) );

	if ( $field_name === 'bus' && get_field( 'bus_source_url', $destination_id ) ) : ?>
						<a href="<?php echo esc_url( get_field( 'bus_source_url', $destination_id ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( get_field( 'bus_source_label', $destination_id ) ); ?> ↗</a>
    <?php endif; ?>
					</div>
<?php endforeach; ?>
					<div class="trip-text-links" data-trip-travel-links></div>

				</div>
				<div class="trip-map" data-trip-map=""><?php
?>
					<a
	class="action trip-map-link"
	data-trip-map-link
	href="<?php echo esc_url( $map_url ); ?>"
	target="_blank"
	rel="noopener"
>
	<?php esc_html_e( 'Open location in Google Maps', 'ghumnajaun' ); ?> ↗
					</a>
				</div>
			</div>
		</section>
