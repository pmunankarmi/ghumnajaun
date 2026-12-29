<?php
/** Visible, language-specific topic links for a destination or article. */
defined( 'ABSPATH' ) || exit;
$post_id = (int) ( $args['post_id'] ?? 0 );
if ( ! $post_id || post_password_required( $post_id ) ) {
	return;
}
$terms = get_the_terms( $post_id, 'post_tag' );
if ( is_wp_error( $terms ) || ! $terms ) {
	return;
}
$links = array();
foreach ( $terms as $term ) {
	$url = get_term_link( $term );
	if ( ! is_wp_error( $url ) ) {
		$links[] = '<a class="page-link" rel="tag" href="' . esc_url( $url ) . '">' . esc_html( $term->name ) . '</a>';
	}
}
if ( ! $links ) {
	return;
}
$label = gj_is_nepali() ? 'सम्बन्धित विषय' : 'Related topics';
?>
<?php if ( ! empty( $args['container'] ) ) : ?><div class="body container-xl"><?php endif; ?>
<nav class="travel-tags" aria-label="<?php echo esc_attr( $label ); ?>">
	<span class="travel-tags-label"><?php echo esc_html( $label ); ?>:</span>
	<?php echo implode( '', $links ); ?>
</nav>
<?php if ( ! empty( $args['container'] ) ) : ?></div><?php endif; ?>
