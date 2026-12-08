<?php
/** Destination: gallery. @package Ghumnajaun */
defined( 'ABSPATH' ) || exit;

$destination_id = get_the_ID();
// Optional heading override for this destination.
$gallery_heading = get_field( 'gallery_heading', $destination_id ) ?: __( 'Photo gallery', 'ghumnajaun' );
$gallery_ids = get_field( 'gallery', $destination_id ) ?: array();

if ( ! $gallery_ids && has_post_thumbnail() ) {
	$gallery_ids = array( get_post_thumbnail_id() );
}
?>
<?php
if ( $gallery_ids ) : ?>
		<section aria-labelledby="gj-gallery-title" id="gj-gallery">
			<h2 id="gj-gallery-title"><?php echo esc_html( $gallery_heading ); ?></h2>
			<div class="trip-gallery-grid">
		<?php foreach ( array_unique( $gallery_ids ) as $image_id ) :
			$caption = wp_get_attachment_caption( $image_id );
			$photo_title = $caption ?: ( get_post_meta( $image_id, '_wp_attachment_image_alt', true ) ?: get_the_title() ); ?>
				<figure class="trip-gallery-item">
					<a data-gallery-link href="<?php echo esc_url( wp_get_original_image_url( $image_id ) ); ?>">
        <?php echo wp_get_attachment_image( $image_id, 'large', false, array( 'class' => 'trip-gallery-photo', 'data-trip-photo' => 'media-' . $image_id, 'data-photo-title' => $photo_title, 'loading' => 'lazy', 'sizes' => '(max-width:767px) calc(50vw - 26px), (max-width:1199px) calc(33vw - 32px), 460px' ) ); ?>
					</a>
    <?php if ( $caption ) : ?><figcaption><?php echo esc_html( $caption ); ?></figcaption><?php endif; ?>
				</figure>
<?php endforeach; ?>
			</div>
		</section>

<?php endif; ?>
