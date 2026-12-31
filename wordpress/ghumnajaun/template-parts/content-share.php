<?php
/** Privacy-friendly visitor sharing for the current public article or guide. @package Ghumnajaun */
defined( 'ABSPATH' ) || exit;

$share_id = (int) ( $args['post_id'] ?? get_the_ID() );
if ( ! $share_id || 'publish' !== get_post_status( $share_id ) || is_preview() || get_post_field( 'post_password', $share_id ) ) {
	return;
}
$share_url = get_permalink( $share_id );
if ( ! $share_url ) {
	return;
}
$share_title = html_entity_decode( wp_strip_all_tags( get_the_title( $share_id ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
$encoded_url = rawurlencode( $share_url );
$encoded_title = rawurlencode( $share_title );
$links = array(
	array( 'facebook', __( 'Facebook', 'ghumnajaun' ), 'https://www.facebook.com/sharer/sharer.php?u=' . $encoded_url ),
	array( 'whatsapp', __( 'WhatsApp', 'ghumnajaun' ), 'https://wa.me/?text=' . rawurlencode( $share_title . "\n" . $share_url ) ),
	array( 'x', __( 'X', 'ghumnajaun' ), 'https://twitter.com/intent/tweet?text=' . $encoded_title . '&url=' . $encoded_url ),
);
?>
<div class="content-share" role="group" aria-label="<?php esc_attr_e( 'Share this page', 'ghumnajaun' ); ?>" data-content-share data-share-url="<?php echo esc_attr( $share_url ); ?>" data-share-copied="<?php esc_attr_e( 'Link copied!', 'ghumnajaun' ); ?>" data-share-copy-manual="<?php esc_attr_e( 'Select and copy the link below.', 'ghumnajaun' ); ?>">
	<?php foreach ( $links as $link ) : ?>
		<a class="content-share-button content-share-<?php echo esc_attr( $link[0] ); ?>" href="<?php echo esc_url( $link[2] ); ?>" aria-label="<?php echo esc_attr( $link[1] ); ?>" title="<?php echo esc_attr( $link[1] ); ?>" target="_blank" rel="noopener noreferrer">
			<?php if ( 'facebook' === $link[0] ) : ?>
				<svg aria-hidden="true" viewBox="0 0 24 24" fill="currentColor"><path d="M14 22v-9h3l.5-3.5H14V7.3c0-1 .3-1.7 1.8-1.7h1.9V2.4a24 24 0 0 0-2.8-.2c-2.8 0-4.8 1.7-4.8 4.9v2.4H7V13h3.1v9H14Z"/></svg>
			<?php elseif ( 'whatsapp' === $link[0] ) : ?>
				<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20.6 11.8a8.6 8.6 0 0 1-12.9 7.5L3 20.6l1.3-4.5a8.6 8.6 0 1 1 16.3-4.3Z"/><path fill="currentColor" stroke="none" d="M8.4 7.2c.9-.6 1.5.5 2 1.6.3.7-.4 1.1-.8 1.6 1 1.8 2.3 3.1 4.2 4 .5-.5 1-1.2 1.6-.9 1.1.5 2.2 1.1 1.7 2-.6 1.2-1.9 1.6-3.4 1-3.7-1.4-6.7-4.5-6.8-7.3 0-.8.5-1.6 1.5-2Z"/></svg>
			<?php else : ?>
				<svg aria-hidden="true" viewBox="0 0 24 24" fill="currentColor"><path d="M18.9 2h3.3l-7.3 8.4L23.5 22h-6.7l-5.3-7.1L5.3 22H2l7.9-9.1L1 2h6.9l4.8 6.4L18.9 2ZM17.7 20h1.8L6.9 4H5L17.7 20Z"/></svg>
			<?php endif; ?>
		</a>
	<?php endforeach; ?>
	<button class="content-share-button content-share-copy" type="button" aria-label="<?php esc_attr_e( 'Copy link', 'ghumnajaun' ); ?>" title="<?php esc_attr_e( 'Copy link', 'ghumnajaun' ); ?>" data-share-copy hidden>
		<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M10 13a4 4 0 0 0 6 0l4-4a4 4 0 0 0-6-6l-2 2M14 11a4 4 0 0 0-6 0l-4 4a4 4 0 0 0 6 6l2-2"/></svg>
	</button>
	<span class="content-share-status" data-share-status role="status" aria-live="polite" hidden></span>
	<input class="content-share-link" data-share-fallback type="url" aria-label="<?php esc_attr_e( 'Page link', 'ghumnajaun' ); ?>" readonly value="<?php echo esc_attr( $share_url ); ?>" hidden>
</div>
