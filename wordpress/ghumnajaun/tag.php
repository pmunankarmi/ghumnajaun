<?php
/** Shared topic archive: native WordPress pagination includes posts and destinations. */
get_header();
$data = gj_site_data();
?>
<section class="body container-xl tag-index">
	<h1 data-reveal="fade-up"><?php echo esc_html( single_tag_title( '', false ) ); ?></h1>
	<?php gj_archive_description(); ?>
	<?php if ( ! have_posts() ) : ?>
		<p><?php echo esc_html( gj_is_nepali() ? 'यस विषयमा हाल कुनै लेख छैन।' : 'No guides or articles for this topic yet.' ); ?></p>
	<?php else : ?>
	<div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 g-4 place-row">
		<?php while ( have_posts() ) : the_post();
			$id = get_the_ID();
			if ( get_post_type( $id ) === 'destination' ) {
				$canonical = gj_canonical_title( $id );
				get_template_part( 'template-parts/cards/destinations', null, array( 'names' => array( $canonical ), 'titles' => array( $canonical => get_the_title( $id ) ), 'data' => $data ) );
			} else {
				$record = array(
					'id' => $id,
					'category' => implode( ', ', wp_get_post_categories( $id, array( 'fields' => 'names' ) ) ),
					'photo' => 'media-' . get_post_thumbnail_id( $id ),
				);
				get_template_part( 'template-parts/cards/articles', null, array( 'posts' => array( $record ), 'data' => $data ) );
			}
		endwhile; ?>
	</div>
	<?php the_posts_pagination( array(
		'mid_size' => 2,
		'prev_text' => gj_is_nepali() ? '← अघिल्लो' : '← Previous',
		'next_text' => gj_is_nepali() ? 'पछिल्लो →' : 'Next →',
	) ); ?>
	<?php endif; ?>
</section>
<?php get_footer(); ?>
