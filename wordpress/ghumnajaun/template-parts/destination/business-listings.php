<?php
/** Standard listings first, then featured businesses. Never render unpublished records. @package Ghumnajaun */
defined( 'ABSPATH' ) || exit;
$groups = $args['groups'] ?? array();
$types = gj_business_types();
foreach ( array( 'free' => __( 'Local businesses', 'ghumnajaun' ), 'featured' => __( 'Featured businesses', 'ghumnajaun' ) ) as $tier => $heading ) :
	if ( empty( $groups[$tier] ) ) { continue; }
	$featured = 'featured' === $tier;
	?>
	<div class="trip-business-listings trip-business-<?php echo esc_attr( $tier ); ?>">
		<h3><?php echo esc_html( $heading ); ?></h3>
		<?php if ( $featured ) : ?><div class="trip-business-grid"><?php else : ?><ul class="trip-business-list"><?php endif; ?>
		<?php foreach ( $groups[$tier] as $business ) :
			$id = $business->ID;
			$ne = gj_is_nepali();
			$title = ( $ne ? get_post_meta( $id, 'business_name_ne', true ) : '' ) ?: $business->post_title;
			$description = ( $ne ? get_post_meta( $id, 'business_description_ne', true ) : '' ) ?: get_post_meta( $id, 'business_description', true );
			$type = $types[get_post_meta( $id, 'business_type', true )] ?? '';
			$location = get_post_meta( $id, 'business_location', true );
			if ( ! $featured ) : ?>
				<li class="trip-business-list-row">
					<strong><?php echo esc_html( $title ); ?></strong>
					<?php if ( $type || $location ) : ?><span class="trip-business-list-meta"><?php echo esc_html( implode( ' · ', array_filter( array( $type, $location ) ) ) ); ?></span><?php endif; ?>
					<?php if ( $description ) : ?><span class="trip-business-list-description"><?php echo esc_html( $description ); ?></span><?php endif; ?>
				</li>
			<?php
				continue;
			endif;
			$phone = gj_business_phone( get_post_meta( $id, 'business_phone', true ) );
			$whatsapp = gj_business_phone( get_post_meta( $id, 'business_whatsapp', true ) );
			$website = gj_business_http_url( get_post_meta( $id, 'business_website', true ) );
			$maps = gj_business_http_url( get_post_meta( $id, 'business_maps', true ) );
			?>
			<article class="trip-card trip-business-card">
				<?php if ( $featured && has_post_thumbnail( $id ) ) : ?>
					<div class="trip-business-photo"><?php echo get_the_post_thumbnail( $id, 'large', array( 'loading' => 'lazy', 'decoding' => 'async' ) ); ?></div>
				<?php endif; ?>
				<div class="trip-business-copy">
					<?php if ( $featured ) : ?><span class="trip-business-badge"><?php esc_html_e( 'Featured business', 'ghumnajaun' ); ?></span><?php endif; ?>
					<h4><?php echo esc_html( $title ); ?></h4>
					<?php if ( $type || $location ) : ?><p class="trip-business-meta"><?php echo esc_html( implode( ' · ', array_filter( array( $type, $location ) ) ) ); ?></p><?php endif; ?>
					<?php if ( $description ) : ?><p><?php echo esc_html( $description ); ?></p><?php endif; ?>
					<?php if ( $phone || $whatsapp || $website || $maps ) : ?>
						<div class="guide-links trip-business-links">
							<?php if ( $phone ) : ?><a class="page-link" href="<?php echo esc_url( 'tel:' . $phone ); ?>"><?php esc_html_e( 'Call', 'ghumnajaun' ); ?></a><?php endif; ?>
							<?php if ( $whatsapp && str_starts_with( $whatsapp, '+' ) ) : ?><a class="page-link" href="<?php echo esc_url( 'https://wa.me/' . ltrim( $whatsapp, '+' ) ); ?>" target="_blank" rel="noopener nofollow"><?php esc_html_e( 'WhatsApp', 'ghumnajaun' ); ?> ↗</a><?php endif; ?>
							<?php if ( $maps ) : ?><a class="page-link" href="<?php echo esc_url( $maps ); ?>" target="_blank" rel="noopener nofollow"><?php esc_html_e( 'Get directions', 'ghumnajaun' ); ?> ↗</a><?php endif; ?>
							<?php if ( $website ) : ?><a class="page-link" href="<?php echo esc_url( $website ); ?>" target="_blank" rel="<?php echo $featured ? 'noopener sponsored' : 'noopener nofollow'; ?>"><?php esc_html_e( 'Visit website', 'ghumnajaun' ); ?> ↗</a><?php endif; ?>
						</div>
					<?php endif; ?>
				</div>
			</article>
		<?php endforeach; ?>
		<?php if ( $featured ) : ?></div><?php else : ?></ul><?php endif; ?>
	</div>
<?php endforeach; ?>
