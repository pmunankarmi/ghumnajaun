<?php
/** Destination: day plan. @package Ghumnajaun */
defined( 'ABSPATH' ) || exit;

$destination_id = get_the_ID();
$section_state = gj_destination_sections( $destination_id );
if ( ! $section_state['day'] ) { return; }
// Optional heading override for this destination.
$day_plan_heading = get_field( 'day_plan_heading', $destination_id ) ?: __( 'Make a day of it', 'ghumnajaun' );
$day_plan = $section_state['plan'];
$nearby_stops = $section_state['nearby_stops'];
$related_ids = get_field( 'related', $destination_id ) ?: array();
?>
<section aria-labelledby="gj-day-title" id="gj-day">
			<h2 id="gj-day-title"><?php echo esc_html( $day_plan_heading ); ?></h2>
			<div class="trip-section-grid">
				<ol class="trip-day-plan" data-trip-plan="">
					<?php
foreach ( $day_plan as $stage ) :
	$stage_copy = esc_html( $stage['stage_description'] );

	if ( ! empty( $stage['stage_link_label'] ) && ! empty( $stage['stage_link_url'] ) ) {
		$stage_copy = str_replace( esc_html( $stage['stage_link_label'] ), '<a href="' . esc_url( $stage['stage_link_url'] ) . '">' . esc_html( $stage['stage_link_label'] ) . '</a>', $stage_copy );
	} ?>
					<li>
						<strong><?php echo esc_html( $stage['stage_title'] ); ?></strong>
						<span><?php echo wp_kses_post( $stage_copy ); ?></span>
					</li>
<?php endforeach; ?>

				</ol>
				<?php if ( $section_state['nearby'] ) : ?>
				<div class="trip-card">
					<h3><?php esc_html_e( 'Nearby stops', 'ghumnajaun' ); ?></h3>
					<p data-trip-nearby-note=""><?php echo esc_html( get_field( 'nearby_note', $destination_id ) ); ?></p>
					<div class="trip-nearby-list" data-trip-nearby-links="">
						<?php
if ( ! $nearby_stops ) {
	foreach ( $related_ids as $related_id ) {
		if ( get_post_status( $related_id ) === 'publish' ) {
			$nearby_stops[] = array( 'nearby_label' => get_the_title( $related_id ), 'nearby_url' => get_permalink( $related_id ) );
		}
	}
}

foreach ( $nearby_stops as $nearby ) :
	if ( empty( $nearby['nearby_label'] ) ) {
		continue;
	}
	$nearby_url = $nearby['nearby_url'] ?? '';
	$nearby_id = $nearby_url ? url_to_postid( $nearby_url ) : 0;

	// Older shared-slug links may need a native post lookup before translation.
	if ( ! $nearby_id && wp_parse_url( $nearby_url, PHP_URL_HOST ) === wp_parse_url( home_url(), PHP_URL_HOST ) ) {
		$nearby_path = (string) wp_parse_url( $nearby_url, PHP_URL_PATH );

		if ( strpos( $nearby_path, '/destination/' ) !== false ) {
			$nearby_post = get_page_by_path( basename( untrailingslashit( $nearby_path ) ), OBJECT, 'destination' );
			$nearby_id = $nearby_post ? $nearby_post->ID : 0;
		}
	}

	if ( $nearby_id && function_exists( 'pll_current_language' ) && function_exists( 'pll_get_post' ) ) {
		$translated_id = pll_get_post( $nearby_id, pll_current_language() );

		if ( $translated_id && get_post_status( $translated_id ) === 'publish' ) {
			$nearby_id = $translated_id;
			$nearby_url = get_permalink( $nearby_id );
		}
	}
	// Editable row values take priority over the linked guide’s native fields.
	$nearby_image = (int) ( $nearby['nearby_image'] ?? 0 );
	$nearby_description = $nearby['nearby_description'] ?? '';

	if ( $nearby_id && get_post_status( $nearby_id ) === 'publish' ) {
		$nearby_image = $nearby_image ?: get_post_thumbnail_id( $nearby_id );
		$nearby_description = $nearby_description ?: wp_trim_words( wp_strip_all_tags( get_the_excerpt( $nearby_id ) ), 26 );
	}
	?>
    <article class="trip-nearby-stop">
        <?php if ( $nearby_image ) : ?>
            <?php echo wp_get_attachment_image( $nearby_image, 'medium', false, array( 'class' => 'trip-nearby-image', 'loading' => 'lazy', 'sizes' => '(max-width: 700px) 84px, 112px' ) ); ?>
        <?php endif; ?>
        <div class="trip-nearby-content">
            <h4 class="trip-nearby-title"><?php echo esc_html( $nearby['nearby_label'] ); ?></h4>
            <?php if ( $nearby_description ) : ?>
            <p><?php echo esc_html( $nearby_description ); ?></p>
            <?php endif; ?>
            <?php if ( $nearby_url ) : ?>
            <a class="page-link trip-nearby-link" href="<?php echo esc_url( $nearby_url ); ?>">
                <?php echo esc_html( $nearby_id ? __( 'Explore destination', 'ghumnajaun' ) : __( 'View details', 'ghumnajaun' ) ); ?> <span aria-hidden="true">↗</span>
            </a>
            <?php endif; ?>
        </div>
    </article>
<?php endforeach; ?>

					</div>
				</div>
				<?php endif; ?>
			</div>
		</section>
