<?php
/** Destination guide. @package Ghumnajaun */
get_header();
while ( have_posts() ) :
	the_post();

	$destination_id = get_the_ID();
	$section_state = gj_destination_sections( $destination_id );
	$business_groups = gj_destination_businesses( $destination_id );
	$related_names = gj_related_destinations( $destination_id );
	// Section headings come from ACF, with standard labels when empty.
	$related_heading = get_field( 'related_heading', $destination_id ) ?: __( 'Related destinations', 'ghumnajaun' );
	$about_heading = get_field( 'about_heading', $destination_id ) ?: __( 'About this destination', 'ghumnajaun' );
	$name = gj_canonical_title( $destination_id );
	$address = get_field( 'address', $destination_id ) ?: $name;
	$map_url = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( $address );
	$gallery_ids = get_field( 'gallery', $destination_id ) ?: array();

	if ( ! $gallery_ids && has_post_thumbnail() ) {
		$gallery_ids = array( get_post_thumbnail_id() );
	}
	$stops = array_values( array_filter( get_field( 'stops', $destination_id ) ?: array(), static function ( $stop ) {
		return gj_destination_has_content( $stop['stop_title'] ?? '' ) || gj_destination_has_content( $stop['stop_description'] ?? '' );
	} ) );
	$description = get_field( 'destination_description', $destination_id );
	$history = get_field( 'history', $destination_id );
	$video_url = get_field( 'video_url', $destination_id );
	$best_time_content = get_field( 'best_time_content', $destination_id );
	$travel_tips_content = get_field( 'travel_tips_content', $destination_id );
	$important_notice_content = get_field( 'important_notice_content', $destination_id );
	$text_activities_intro = get_field( 'activities_intro', $destination_id );
	$text_activities = array();
	foreach ( get_field( 'activities', $destination_id ) ?: array() as $activity ) {
		if ( gj_destination_has_content( $activity['activity_title'] ?? '' ) && gj_destination_has_content( $activity['activity_description'] ?? '' ) ) {
			$text_activities[] = $activity;
		}
	}
	$has_text_activities = gj_destination_has_content( $text_activities_intro ) || ! empty( $text_activities );
	// One filtered set supplies navigation, visible answers and FAQPage schema.
	$faqs = gj_destination_faqs( $destination_id );

	?>
<section class="destination-trip" data-screen="detail">
		<?php get_template_part( 'template-parts/destination/hero' ); ?>
	<nav aria-label="On this page" class="body trip-jumps container-xl">
		<?php if ( gj_destination_has_content( $description ) ) : ?>
		<a class="page-link" href="#gj-about"><?php esc_html_e( 'About this destination', 'ghumnajaun' ); ?></a>
		<?php endif; ?>
		<?php if ( $stops ) : ?>
		<a class="page-link" href="#gj-things"><?php esc_html_e( 'Places to visit', 'ghumnajaun' ); ?></a>
		<?php endif; ?>
		<?php if ( gj_destination_has_content( $best_time_content ) ) : ?>
		<a class="page-link" href="#gj-best-time"><?php esc_html_e( 'Best Time to Visit', 'ghumnajaun' ); ?></a>
		<?php endif; ?>
		<?php if ( gj_destination_has_content( $travel_tips_content ) ) : ?>
		<a class="page-link" href="#gj-travel-tips"><?php esc_html_e( 'Visitor Information and Travel Tips', 'ghumnajaun' ); ?></a>
		<?php endif; ?>
		<?php if ( $has_text_activities ) : ?>
		<a class="page-link" href="#gj-experiences"><?php esc_html_e( 'Things to do', 'ghumnajaun' ); ?></a>
		<?php endif; ?>
		<?php if ( gj_destination_has_content( $history ) ) : ?>
		<a class="page-link" data-trip-history-jump="" href="#gj-history">
			<?php esc_html_e( 'History', 'ghumnajaun' ); ?>
		</a>
		<?php endif;

	if ( $video_url ) : ?>
		<a class="page-link" href="#gj-vlog-title"><?php esc_html_e( 'Watch the vlog', 'ghumnajaun' ); ?></a>
		<?php endif;

	if ( $gallery_ids ) : ?>
		<a class="page-link" href="#gj-gallery"><?php esc_html_e( 'Photo gallery', 'ghumnajaun' ); ?></a>
		<?php endif; ?>
		<?php if ( $section_state['visit'] ) : ?>
		<a class="page-link" href="#gj-visit"><?php esc_html_e( 'Plan your visit', 'ghumnajaun' ); ?></a>
		<?php endif; ?>
		<?php if ( $section_state['getting'] ) : ?>
		<a class="page-link" href="#gj-getting"><?php esc_html_e( 'Getting there', 'ghumnajaun' ); ?></a>
		<?php endif; ?>
		<?php if ( $section_state['eat'] || gj_business_section_available( $destination_id ) || ! empty( $business_groups['free'] ) || ! empty( $business_groups['featured'] ) ) : ?>
		<a class="page-link" href="#gj-eat"><?php esc_html_e( 'Eat & stay', 'ghumnajaun' ); ?></a>
		<?php endif; ?>
		<?php if ( $section_state['day'] ) : ?>
		<a class="page-link" href="#gj-day"><?php esc_html_e( 'Make a day of it', 'ghumnajaun' ); ?></a>
		<?php endif; ?>
		<?php if ( $faqs ) : ?>
		<a class="page-link" href="#gj-faq"><?php esc_html_e( 'FAQs', 'ghumnajaun' ); ?></a>
		<?php endif; ?>
	</nav>
	<div class="body trip-main container-xl">
		<?php if ( gj_destination_has_content( $important_notice_content ) ) : ?>
		<section class="trip-important-notice" aria-labelledby="gj-important-notice-title" id="gj-important-notice">
			<svg class="trip-notice-icon" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
				<path d="M10.3 3.9 2.1 18a2 2 0 0 0 1.7 3h16.4a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z" />
				<path d="M12 9v4m0 4h.01" />
			</svg>
			<div class="trip-notice-copy">
				<h2 id="gj-important-notice-title"><?php echo esc_html( get_field( 'important_notice_heading', $destination_id ) ?: __( 'Important Notice', 'ghumnajaun' ) ); ?></h2>
				<div><?php echo wp_kses_post( wpautop( $important_notice_content ) ); ?></div>
			</div>
		</section>
		<?php endif; ?>
		<?php if ( gj_destination_has_content( $description ) ) : ?>
		<section aria-labelledby="gj-about-title" id="gj-about">
			<h2 id="gj-about-title"><?php echo esc_html( $about_heading ); ?></h2>
			<div class="trip-description"><?php echo wp_kses_post( wpautop( $description ) ); ?></div>
		</section>
		<?php endif; ?>
		<?php if ( $stops ) {
			get_template_part( 'template-parts/destination/things-to-do', null, array( 'stops' => $stops ) );
		} ?>
		<?php if ( gj_destination_has_content( $best_time_content ) ) : ?>
		<section aria-labelledby="gj-best-time-title" id="gj-best-time">
			<h2 id="gj-best-time-title"><?php echo esc_html( get_field( 'best_time_heading', $destination_id ) ?: __( 'Best Time to Visit', 'ghumnajaun' ) ); ?></h2>
			<div><?php echo wp_kses_post( wpautop( $best_time_content ) ); ?></div>
		</section>
		<?php endif; ?>
		<?php if ( gj_destination_has_content( $travel_tips_content ) ) : ?>
		<section aria-labelledby="gj-travel-tips-title" id="gj-travel-tips">
			<h2 id="gj-travel-tips-title"><?php echo esc_html( get_field( 'travel_tips_heading', $destination_id ) ?: __( 'Visitor Information and Travel Tips', 'ghumnajaun' ) ); ?></h2>
			<div><?php echo wp_kses_post( wpautop( $travel_tips_content ) ); ?></div>
		</section>
		<?php endif; ?>
		<?php if ( $has_text_activities ) {
			get_template_part( 'template-parts/destination/things-to-do-text', null, array( 'activities' => $text_activities, 'intro' => $text_activities_intro ) );
		} ?>
		<?php get_template_part( 'template-parts/destination/history-and-video' ); ?>
		<?php get_template_part( 'template-parts/destination/gallery' ); ?>
		<?php get_template_part( 'template-parts/destination/plan-your-visit' ); ?>
		<?php get_template_part( 'template-parts/destination/eat-and-stay', null, array( 'business_groups' => $business_groups ) ); ?>
		<?php get_template_part( 'template-parts/destination/day-plan' ); ?>
		<?php if ( $faqs ) {
			get_template_part( 'template-parts/destination/faq', null, array( 'faqs' => $faqs ) );
		} ?>

	</div>
	<?php get_template_part( 'template-parts/destination/feedback' ); ?>
	<?php get_template_part( 'template-parts/content-tags', null, array( 'post_id' => $destination_id, 'container' => true ) ); ?>
	<?php if ( $related_names ) : ?>
	<section aria-labelledby="gj-related-title" class="body trip-related container-xl">
		<h2 id="gj-related-title"><?php echo esc_html( $related_heading ); ?></h2>
		<div
			class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 g-4 place-row"
			data-trip-related=""
		>
			<?php
get_template_part( 'template-parts/cards/destinations', null, array( 'names' => $related_names, 'data' => gj_site_data() ) );
	?>

		</div>
	</section>
	<?php endif; ?>
	<div class="trip-mobile-bar">
		<a
			class="action trip-action"
			data-trip-directions=""
			href="<?php echo esc_url( $map_url ); ?>"
			rel="noopener"
			target="_blank"
		>
			<?php esc_html_e( 'Get directions', 'ghumnajaun' ); ?>
			<span aria-hidden="true" class="link-arrow">↗</span>
		</a>
	</div>
</section>

<?php
	echo gj_destination_reading_html( get_the_ID() );
endwhile;
?>
<dialog
	aria-labelledby="gj-stop-photo-title"
	class="search-dialog stop-photo-dialog"
	id="gj-stop-photo-dialog"
>
	<div class="search-dialog-heading">
		<h2 id="gj-stop-photo-title"><?php esc_html_e( 'Stop photo', 'ghumnajaun' ); ?></h2>
		<button
			aria-label="Close photo"
			autofocus=""
			class="search-close"
			id="gj-stop-photo-close"
			type="button"
		>
			<svg aria-hidden="true" viewbox="0 0 24 24">
				<path d="m6 6 12 12M18 6 6 18"></path>
			</svg>
		</button>
	</div>
	<figure>
		<div class="stop-photo-stage">
			<img alt="" hidden="" id="gj-stop-photo-large" />
			<p id="gj-stop-photo-status" role="status"></p>
		</div>
		<figcaption id="gj-stop-photo-caption"></figcaption>
	</figure>
	<div
		aria-label="Choose a stop photo"
		class="stop-photo-thumbnails"
		hidden=""
		id="gj-stop-photo-thumbnails"
		role="group"
	></div>
	<div class="stop-photo-controls" hidden="" id="gj-stop-photo-controls">
		<button
			aria-label="Previous stop photo"
			id="gj-stop-photo-previous"
			type="button"
		>
			<svg aria-hidden="true" viewbox="0 0 24 24">
				<path d="m14 6-6 6 6 6"></path>
			</svg>
		</button>
		<span id="gj-stop-photo-position" role="status"></span>
		<button aria-label="Next stop photo" id="gj-stop-photo-next" type="button">
			<svg aria-hidden="true" viewbox="0 0 24 24">
				<path d="m10 6 6 6-6 6"></path>
			</svg>
		</button>
	</div>
</dialog>
<?php get_footer(); ?>
