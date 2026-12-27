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
<?php $section_state = gj_destination_sections( $destination_id ); ?>
<?php if ( $section_state['visit'] ) : ?>
<section aria-labelledby="gj-visit-title" id="gj-visit">
 <h2 id="gj-visit-title"><?php echo esc_html( $visit_heading ); ?></h2>
 <div class="trip-section-grid" data-trip-visit="">
 <?php $visit_notes = $section_state['visit_notes'];
 if ( gj_destination_has_content( $visit_notes ) ) :
  if ( str_contains( $visit_notes, 'trip-card' ) ) :
   echo gj_rich_layout( $visit_notes );
  else : ?>
  <div class="trip-card trip-visit-notes wp-content"><?php echo wp_kses_post( wpautop( $visit_notes ) ); ?></div>
  <?php endif;
 endif;
 $facilities = get_field( 'facilities', $destination_id );
 if ( gj_destination_has_content( $facilities ) && ! str_contains( $visit_notes ?: '', 'trip-card' ) ) : ?>
 <div class="trip-card"><h3><?php esc_html_e( 'Facilities and accessibility', 'ghumnajaun' ); ?></h3><div class="wp-content"><?php echo wp_kses_post( wpautop( $facilities ) ); ?></div></div>
 <?php endif; ?>
 </div>
</section>
<?php endif; ?>
<?php if ( $section_state['getting'] ) : ?>
		<section aria-labelledby="gj-getting-title" id="gj-getting">
			<h2 id="gj-getting-title"><?php echo esc_html( $transport_heading ); ?></h2>
   <?php $transport_intro = get_field( 'transport_intro', $destination_id );
   if ( gj_destination_has_content( $transport_intro ) ) : ?>
   <div class="wp-content trip-transport-intro"><?php echo wp_kses_post( wpautop( $transport_intro ) ); ?></div>
   <?php endif; ?>
			<div class="trip-section-grid trip-getting-grid">
				<div class="trip-card trip-transport" data-trip-transport="">
					<?php
 $transport_modes = array(
  'bus' => get_field( 'bus_heading', $destination_id ) ?: __( 'By bus', 'ghumnajaun' ),
  'car' => get_field( 'car_heading', $destination_id ) ?: __( 'By car', 'ghumnajaun' ),
  'motorcycle' => get_field( 'motorcycle_heading', $destination_id ) ?: __( 'By motorcycle', 'ghumnajaun' ),
 );
 $first_mode = get_field( 'transport_first', $destination_id );
 if ( isset( $transport_modes[$first_mode] ) ) {
  $transport_modes = array( $first_mode => $transport_modes[$first_mode] ) + $transport_modes;
 }
foreach ( $transport_modes as $field_name => $label ) :
 if ( ! gj_destination_has_content( get_field( $field_name, $destination_id ) ) ) { continue; } ?>
					<div>
						<h3><?php echo esc_html( $label ); ?></h3>
    <?php echo wp_kses_post( gj_transport_html( get_field( $field_name, $destination_id ) ?: '' ) );

	if ( $field_name === 'bus' && get_field( 'bus_source_url', $destination_id ) ) : ?>
						<a href="<?php echo esc_url( get_field( 'bus_source_url', $destination_id ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( get_field( 'bus_source_label', $destination_id ) ); ?> ↗</a>
    <?php endif; ?>
					</div>
<?php endforeach; ?>
    <?php $transport_tips = get_field( 'transport_tips', $destination_id );
    if ( gj_destination_has_content( $transport_tips ) ) : ?>
     <div class="trip-transport-tips">
      <h3><?php echo esc_html( get_field( 'transport_tips_heading', $destination_id ) ?: __( 'Travel tips', 'ghumnajaun' ) ); ?></h3>
      <div class="wp-content"><?php echo wp_kses_post( wpautop( $transport_tips ) ); ?></div>
     </div>
    <?php endif; ?>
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

<?php endif; ?>
