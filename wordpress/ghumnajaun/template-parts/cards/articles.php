<?php
/** Cards articles. @package Ghumnajaun */
defined( 'ABSPATH' ) || exit;

$data = $args['data'] ?? gj_site_data();
$limit = (int) ( $args['limit'] ?? 0 );
$article_cards = $args['posts'] ?? ( $limit ? array_slice( $data['blogPosts'], 0, $limit ) : $data['blogPosts'] );

foreach ( $article_cards as $article_card ) :

	$post_id = $article_card['id'];

	if ( is_category() && ! has_category( get_queried_object_id(), $post_id ) ) {
		continue;
	}
	$photo = $data['photos'][$article_card['photo']] ?? null;
	?>
<div class="col" data-reveal="fade-up">
	<a class="place page-link blog-card" href="<?php echo esc_url( get_permalink( $post_id ) ); ?>">
		<span class="art"><?php gj_photo_image( $photo, array( 'loading' => 'lazy', 'sizes' => gj_card_image_sizes() ) ); ?></span>
		<span class="info">
			<span class="meta"><?php echo esc_html( wp_strip_all_tags( $article_card['category'] ) ); ?></span>
			<strong><?php echo esc_html( get_the_title( $post_id ) ); ?></strong>
			<span><?php echo esc_html( gj_article_card_excerpt( get_the_excerpt( $post_id ) ) ); ?></span>
			<span class="meta"><?php esc_html_e( 'Read guide', 'ghumnajaun' ); ?> ↗</span>
		</span>
	</a>
</div>
<?php endforeach; ?>
