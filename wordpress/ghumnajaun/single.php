<?php

/** Blog post template. @package Ghumnajaun */
get_header();
while ( have_posts() ) :
	the_post();
	$post_id = get_the_ID();
	$protected = post_password_required( $post_id );
	$view_url = ! $protected && ! is_preview() && gj_blog_is_public( $post_id ) ? rest_url( 'ghumnajaun/v1/blog-views/' . $post_id ) : '';

	?>
<article class="body blog-article container-xl" id="gj-post"<?php if ( $view_url ) : ?> data-blog-views-url="<?php echo esc_url( $view_url ); ?>" data-view-singular="<?php esc_attr_e( '%s view', 'ghumnajaun' ); ?>" data-view-plural="<?php esc_attr_e( '%s views', 'ghumnajaun' ); ?>"<?php endif; ?>>
	<a class="page-link" data-page="blog" href="<?php echo esc_url( gj_home_url( '/blog/' ) ); ?>">
		<?php esc_html_e( '← All travel guides', 'ghumnajaun' ); ?>
	</a>
	<header class="post-heading" data-reveal="fade-up">
		<p class="eyebrow" id="gj-post-category"><?php echo gj_blog_category_links( $post_id ); ?></p>
		<h1 id="gj-post-title"><?php the_title(); ?></h1>
		<?php gj_publisher_byline(); ?>
		<?php get_template_part( 'template-parts/content-share', null, array( 'post_id' => $post_id ) ); ?>
	</header>
	<?php the_post_thumbnail( 'large', array( 'class' => 'post-image', 'id' => 'gj-post-image' ) ); ?>
	<div class="blog-layout<?php echo $protected ? ' blog-layout-protected' : ''; ?>">
		<div class="blog-main">
			<div class="post-body wp-content" id="gj-post-body" data-table-label="<?php esc_attr_e( 'Scrollable table', 'ghumnajaun' ); ?>"><?php echo apply_filters( 'the_content', get_the_content() ); ?></div>
			<?php if ( ! $protected ) : ?>
				<?php get_template_part( 'template-parts/destination/faq', null, array( 'post_type' => 'post', 'faqs' => gj_blog_faqs( $post_id ) ) ); ?>
				<?php get_template_part( 'template-parts/content-tags', null, array( 'post_id' => $post_id ) ); ?>
			<?php endif; ?>
		</div>
		<?php if ( ! $protected ) : ?>
			<?php get_template_part( 'template-parts/blog-sidebar', null, array( 'post_id' => $post_id ) ); ?>
		<?php endif; ?>
	</div>
	<?php if ( ! $protected ) : ?>
		<?php echo gj_blog_article_footer( $post_id ); ?>
	<?php endif; ?>
</article>

<?php
endwhile;
get_footer();
