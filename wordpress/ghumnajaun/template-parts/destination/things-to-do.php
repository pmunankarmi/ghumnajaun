<?php
/** Destination: things to do. @package Ghumnajaun */
defined( 'ABSPATH' ) || exit;

$destination_id = get_the_ID();
$stops = $args['stops'] ?? array_values( array_filter( get_field( 'stops', $destination_id ) ?: array(), static function ( $stop ) {
	return gj_destination_has_content( $stop['stop_title'] ?? '' ) || gj_destination_has_content( $stop['stop_description'] ?? '' );
} ) );
if ( ! $stops ) {
	return;
}
// Optional heading override for this destination.
$things_heading = get_field( 'things_heading', $destination_id ) ?: __( 'Places to visit', 'ghumnajaun' );
$gallery_ids = get_field( 'gallery', $destination_id ) ?: array();

if ( ! $gallery_ids && has_post_thumbnail() ) {
	$gallery_ids = array( get_post_thumbnail_id() );
}
$sources = get_field( 'sources', $destination_id ) ?: array();
$guide_links = get_field( 'guide_links', $destination_id ) ?: array();
$feature_id = (int) get_field( 'feature_image', $destination_id ) ?: ( $gallery_ids[1] ?? 0 );
$feature_caption = get_field( 'feature_caption', $destination_id );

if ( ! $feature_id ) {
	foreach ( $stops as $stop ) {
		if ( ! empty( $stop['stop_image'] ) ) {
			$feature_id = (int) $stop['stop_image'];
			break;
		}
	}
}
?>
<section aria-labelledby="gj-things-title" id="gj-things">
			<div class="trip-section-grid">
				<div>
					<h2 id="gj-things-title"><?php echo esc_html( $things_heading ); ?></h2>
					<ul class="trip-activities" data-trip-activities="">
						<?php
foreach ( $stops as $activity ) :
	$linked_id = (int) ( $activity['stop_destination'] ?? 0 );

	if ( $linked_id && function_exists( 'pll_get_post' ) && function_exists( 'pll_current_language' ) ) {
		$linked_id = pll_get_post( $linked_id, pll_current_language() ) ?: $linked_id;
	}
	$activity_url = $linked_id && get_post_status( $linked_id ) === 'publish' ? get_permalink( $linked_id ) : '';
	$activity_map = ! empty( $activity['stop_map'] ) ? 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( $activity['stop_map'] ) : '';
	$activity_photo = 'media-' . ( $activity['stop_image'] ?? 0 ); ?>
						<li>
	<?php echo wp_get_attachment_image( (int) ( $activity['stop_image'] ?? 0 ), 'thumbnail', false, array( 'class' => 'trip-stop-photo', 'data-trip-photo' => $activity_photo, 'loading' => 'lazy', 'sizes' => '80px' ) ); ?>
							<div>
								<h3><?php if ( ! empty( $activity_url ) ) : ?><a href="<?php echo esc_url( $activity_url ); ?>"><?php echo esc_html( $activity['stop_title'] ); ?></a><?php else :
									echo esc_html( $activity['stop_title'] );
								endif; ?></h3>
								<p><?php echo esc_html( $activity['stop_description'] ); ?></p>
		<?php if ( ! empty( $activity_map ) ) : ?>
								<a
			class="trip-inline-link"
			href="<?php echo esc_url( $activity_map ); ?>"
			target="_blank"
			rel="noopener"
		>
			<?php esc_html_e( 'View on map', 'ghumnajaun' ); ?> ↗
								</a>
		<?php endif;

	if ( ! empty( $activity_url ) ) : ?>
								<a class="trip-inline-link" href="<?php echo esc_url( $activity_url ); ?>"><?php esc_html_e( 'Read destination guide', 'ghumnajaun' ); ?> ↗</a>
		<?php endif; ?>
							</div>
						</li>
<?php endforeach; ?>

					</ul>
					<div class="guide-links" data-trip-feature-link="">
						<?php
	// Prefer the editable guide references when present.
	foreach ( $guide_links ?: $sources as $source ) :
		$source_url = $source['guide_link_url'] ?? $source['source_url'];
		$source_label = $source['guide_link_label'] ?? $source['source_title'];

		if ( function_exists( 'pll_current_language' ) && function_exists( 'pll_get_post' ) ) {
			$source_id = url_to_postid( $source_url );

			if ( ! $source_id && wp_parse_url( $source_url, PHP_URL_HOST ) === wp_parse_url( home_url(), PHP_URL_HOST ) ) {
				$source_path = (string) wp_parse_url( $source_url, PHP_URL_PATH );

				if ( strpos( $source_path, '/destination/' ) !== false ) {
					$source_post = get_page_by_path( basename( untrailingslashit( $source_path ) ), OBJECT, 'destination' );
					$source_id = $source_post ? $source_post->ID : 0;
				}
			}

			if ( ! $source_id && function_exists( 'gj_links_destination_index' ) ) {
				$source_path = untrailingslashit( (string) wp_parse_url( $source_url, PHP_URL_PATH ) );

				foreach ( array( 'en', 'ne' ) as $source_language ) {
					$source_index = gj_links_destination_index( $source_language );

					if ( isset( $source_index['paths'][$source_path] ) ) {
						$source_id = $source_index['paths'][$source_path];
						break;
					}
				}
			}
			$translated_id = $source_id ? pll_get_post( $source_id, function_exists( 'pll_get_post_language' ) ? pll_get_post_language( get_queried_object_id(), 'slug' ) : pll_current_language() ) : 0;

			if ( $translated_id ) {
				$source_url = get_permalink( $translated_id );
			}
		}
		?>
						<a
	class="trip-inline-link"
	href="<?php echo esc_url( $source_url ); ?>"
	target="_blank"
	rel="noopener"
>
	<?php echo esc_html( $source_label ); ?> ↗
						</a>
<?php endforeach; ?>

					</div>
				</div>
				<?php
$feature_title = $feature_caption ?: ( get_post_meta( $feature_id, '_wp_attachment_image_alt', true ) ?: get_the_title() );
$feature_html = $feature_id ? wp_get_attachment_image( $feature_id, 'large', false, array( 'loading' => 'lazy', 'sizes' => '(max-width:700px) calc(100vw - 32px), 50vw', 'data-trip-photo' => 'media-' . $feature_id, 'data-photo-title' => $feature_title ) ) : '';
// Only add the full-image link if the image passed the publication checks.
if ( $feature_html ) : ?>
				<figure class="trip-feature-photo" data-trip-feature="">
					<a class="trip-feature-photo-link" data-trip-feature-photo-link href="<?php echo esc_url( wp_get_original_image_url( $feature_id ) ); ?>" aria-label="<?php echo esc_attr( 'View larger photo of ' . $feature_title ); ?>">
						<?php echo $feature_html; ?>
					</a>
					<figcaption><?php echo esc_html( $feature_caption ?: get_post_meta( $feature_id, '_wp_attachment_image_alt', true ) ); ?></figcaption>

				</figure>
				<?php endif; ?>
			</div>
		</section>
