<?php
/** Language-matched article discovery. @package Ghumnajaun */
defined( 'ABSPATH' ) || exit;
$post_id = (int) ( $args['post_id'] ?? get_the_ID() );
$language = gj_links_language( $post_id );
$popular = gj_blog_most_viewed( $post_id );
$categories = get_terms( array( 'taxonomy' => 'category', 'hide_empty' => true, 'lang' => $language ) );
$destinations = array_filter( gj_article_destinations( $post_id ), static function ( $id ) {
	return (string) get_post_field( 'post_password', $id ) === '';
} );
?>
<aside class="blog-sidebar" aria-label="<?php esc_attr_e( 'Article sidebar', 'ghumnajaun' ); ?>">
	<section class="blog-sidebar-section" data-blog-popular<?php if ( ! $popular ) : ?> hidden<?php endif; ?>>
		<h2><?php esc_html_e( 'Most viewed posts', 'ghumnajaun' ); ?></h2>
		<ul class="blog-sidebar-list" data-blog-popular-list>
			<?php foreach ( $popular as $item ) : ?>
				<li><a href="<?php echo esc_url( $item['url'] ); ?>"><?php echo esc_html( $item['title'] ); ?></a><span class="blog-sidebar-count"><?php echo esc_html( gj_blog_view_label( $item['count'] ) ); ?></span></li>
			<?php endforeach; ?>
		</ul>
	</section>
	<?php if ( ! is_wp_error( $categories ) && $categories ) : ?>
		<section class="blog-sidebar-section">
			<h2><?php esc_html_e( 'Categories', 'ghumnajaun' ); ?></h2>
			<ul class="blog-sidebar-list">
				<?php foreach ( $categories as $term ) :
					$url = get_term_link( $term );
					if ( is_wp_error( $url ) ) {
						continue;
					}
					?>
					<li><a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $term->name ); ?></a></li>
				<?php endforeach; ?>
			</ul>
		</section>
	<?php endif; ?>
	<?php if ( $destinations ) : ?>
		<section class="blog-sidebar-section">
			<h2><?php esc_html_e( 'Related destinations', 'ghumnajaun' ); ?></h2>
			<ul class="blog-sidebar-list">
				<?php foreach ( $destinations as $id ) : ?>
					<li><a href="<?php echo esc_url( get_permalink( $id ) ); ?>"><?php echo esc_html( get_the_title( $id ) ); ?></a></li>
				<?php endforeach; ?>
			</ul>
		</section>
	<?php endif; ?>
</aside>
