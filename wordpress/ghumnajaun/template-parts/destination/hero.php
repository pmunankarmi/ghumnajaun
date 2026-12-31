<?php
/** Destination: hero. @package Ghumnajaun */
defined( 'ABSPATH' ) || exit;

$destination_id = get_the_ID();
$hero_slides = gj_destination_hero_slides( $destination_id );
$name = gj_canonical_title( $destination_id );
$address = get_field( 'address', $destination_id ) ?: $name;
$map_url = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( $address );
$location = get_field( 'guide_location', $destination_id ) ?: $address;
$facts = get_field( 'facts', $destination_id ) ?: array();
?>
<div class="trip-hero">
		<div
			aria-label="<?php echo esc_attr( get_the_title() . ' photos' ); ?>"
			class="swiper trip-photos"
			data-trip-slider=""
			role="region"
		>
			<div class="swiper-wrapper" data-trip-slides="">
				<?php
if ( empty( $hero_slides ) ) {
	echo '<div class="swiper-slide"><div class="trip-photo-placeholder" role="img" aria-label="' . esc_attr( gj_is_nepali() ? 'गन्तव्यको तस्बिर उपलब्ध छैन' : 'Destination photo unavailable' ) . '" style="width:100%;height:100%;min-height:22rem;background:linear-gradient(135deg,#203e34,#677c67)"></div></div>';
}

foreach ( $hero_slides as $index => $slide ) :
 $image_id = $slide['image']; ?>
				<div class="swiper-slide" data-hero-caption="<?php echo esc_attr( $slide['caption'] ); ?>"><?php echo wp_get_attachment_image( $image_id, 'large', false, array( 'class' => $slide['custom'] ? 'trip-selected-hero' : 'trip-gallery-hero', 'data-trip-photo' => 'media-' . $image_id, 'loading' => $index ? 'lazy' : 'eager', 'fetchpriority' => $index ? 'auto' : 'high', 'sizes' => '100vw' ) ); ?></div>
<?php endforeach; ?>

			</div>
			<div
				aria-hidden="true"
				class="banner-timer"
				data-trip-timer=""
				hidden=""
			></div>
			<div
				aria-label="<?php esc_attr_e( 'Choose a destination photo', 'ghumnajaun' ); ?>"
				class="trip-photo-dots"
				role="group"
			></div>
		</div>
		<div class="body trip-hero-inner container-xl">
			<a class="trip-back" data-page="results" href="<?php echo esc_url( gj_home_url( '/explore/' ) ); ?>">
				<?php esc_html_e( '← Back to places', 'ghumnajaun' ); ?>
			</a>
			<div>
				<p class="eyebrow" data-trip-location=""><?php echo esc_html( gj_display_label( $location ) ); ?></p>
				<h1 data-trip-title=""><?php the_title(); ?></h1>
				<?php echo gj_destination_views_html( gj_destination_view_count( get_the_ID() ), $name ); ?>
    <?php $hero_caption = $hero_slides[0]['caption'] ?? ''; ?>
    <p class="trip-hero-caption" data-trip-hero-caption<?php echo $hero_caption === '' ? ' hidden' : ''; ?>><?php echo esc_html( $hero_caption ); ?></p>
			</div>
		</div>
	</div>
	<div class="body trip-heading container-xl">
		<div class="trip-summary">
			<p class="trip-intro" data-trip-intro=""><?php echo esc_html( wp_strip_all_tags( apply_filters( 'the_content', get_the_content() ) ) ); ?></p>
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
		<?php get_template_part( 'template-parts/content-share', null, array( 'post_id' => $destination_id ) ); ?>
		<?php get_template_part( 'template-parts/destination/visitor-information' ); ?>
		<dl class="trip-facts" data-trip-facts=""><?php
// Facts keep the value and its unit together in fact_value.
foreach ( $facts as $fact ) :
	$fact_url = gj_destination_fact_url( $fact['fact_note_url'] ?? '', $destination_id ); ?>
			<div>
				<dt><?php echo esc_html( gj_display_label( $fact['fact_label'] ) ); ?></dt>
				<dd><?php echo esc_html( gj_display_label( $fact['fact_value'] ) ); ?></dd>
				<dd><?php if ( $fact_url ) : ?><a href="<?php echo esc_url( $fact_url ); ?>"><?php echo esc_html( $fact['fact_note'] ); ?></a><?php else :
					echo esc_html( $fact['fact_note'] );
				endif; ?></dd>
			</div>
<?php endforeach; ?>
			<div>
				<dt data-trip-origin><?php esc_html_e( 'From central Kathmandu', 'ghumnajaun' ); ?></dt>
				<dd data-trip-distance></dd>
				<dd><?php esc_html_e( 'Straight-line distance', 'ghumnajaun' ); ?></dd>
			</div>
		</dl>
	</div>
