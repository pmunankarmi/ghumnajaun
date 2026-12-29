<?php
/** Blog. @package Ghumnajaun */
defined( 'ABSPATH' ) || exit;

$data = gj_site_data();
$posts = $data['blogPosts'];
if ( is_category() ) {
	$posts = array_values( array_filter( $posts, static fn ( $post ) => has_category( get_queried_object_id(), $post['id'] ) ) );
}
$page = gj_listing_page( $posts );
?>
<section class="body blog-index container-xl">
	<h1 data-reveal="fade-up"><?php echo esc_html( is_category() ? single_cat_title( '', false ) : __( 'Travel guides', 'ghumnajaun' ) ); ?></h1>
	<?php gj_archive_description(); ?>
	<div id="gj-blog-categories"><?php echo gj_blog_category_navigation(); ?></div>
	<div
		class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 g-4 place-row"
		id="gj-blog-posts"
	>
		<?php get_template_part( 'template-parts/cards/articles', null, array( 'data' => $data, 'posts' => $page['items'] ) ); ?>
	</div>
	<?php gj_listing_pagination( $page, 'gj-blog-posts' ); ?>
</section>
