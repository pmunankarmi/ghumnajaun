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
	array( 'Facebook', 'https://www.facebook.com/sharer/sharer.php?u=' . $encoded_url ),
	array( 'WhatsApp', 'https://wa.me/?text=' . rawurlencode( $share_title . "\n" . $share_url ) ),
	array( 'X', 'https://twitter.com/intent/tweet?text=' . $encoded_title . '&url=' . $encoded_url ),
);
?>
<div class="content-share" role="group" aria-label="<?php esc_attr_e( 'Share this page', 'ghumnajaun' ); ?>" data-content-share data-share-url="<?php echo esc_attr( $share_url ); ?>" data-share-title="<?php echo esc_attr( $share_title ); ?>" data-share-copied="<?php esc_attr_e( 'Link copied!', 'ghumnajaun' ); ?>" data-share-copy-manual="<?php esc_attr_e( 'Select and copy the link below.', 'ghumnajaun' ); ?>">
	<span class="content-share-label"><?php esc_html_e( 'Share:', 'ghumnajaun' ); ?></span>
	<?php foreach ( $links as $link ) : ?>
		<a class="content-share-button" href="<?php echo esc_url( $link[1] ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( __( $link[0], 'ghumnajaun' ) ); ?></a>
	<?php endforeach; ?>
	<button class="content-share-button" type="button" data-share-copy hidden>
		<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M10 13a4 4 0 0 0 6 0l4-4a4 4 0 0 0-6-6l-2 2M14 11a4 4 0 0 0-6 0l-4 4a4 4 0 0 0 6 6l2-2"/></svg>
		<?php esc_html_e( 'Copy link', 'ghumnajaun' ); ?>
	</button>
	<button class="content-share-button" type="button" data-share-native hidden>
		<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 16V3m-4 4 4-4 4 4M5 12v8h14v-8"/></svg>
		<?php esc_html_e( 'More', 'ghumnajaun' ); ?>
	</button>
	<span class="content-share-status" data-share-status role="status" aria-live="polite" hidden></span>
	<input class="content-share-link" data-share-fallback type="url" aria-label="<?php esc_attr_e( 'Page link', 'ghumnajaun' ); ?>" readonly value="<?php echo esc_attr( $share_url ); ?>" hidden>
</div>
