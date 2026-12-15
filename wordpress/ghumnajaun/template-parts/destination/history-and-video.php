<?php
/** Destination: history and video. @package Ghumnajaun */
defined( 'ABSPATH' ) || exit;

$destination_id = get_the_ID();
// Optional heading override for this destination.
$history_heading = get_field( 'history_heading', $destination_id ) ?: __( 'History', 'ghumnajaun' );
$history = get_field( 'history', $destination_id );
$sources = get_field( 'sources', $destination_id ) ?: array();
$history_source_title = get_field( 'history_source_title', $destination_id ) ?: ( $sources[0]['source_title'] ?? __( 'Source', 'ghumnajaun' ) );
$history_source_url = get_field( 'history_source_url', $destination_id ) ?: ( $sources[0]['source_url'] ?? gj_home_url( '/photo-credits/' ) );
$video_url = get_field( 'video_url', $destination_id );
$video_title = get_field( 'video_title', $destination_id ) ?: __( 'Watch the vlog', 'ghumnajaun' );
$video_intro = get_field( 'video_intro', $destination_id );
?>
<?php if ( gj_destination_has_content( $history ) ) : ?>
		<section aria-labelledby="gj-history-title" id="gj-history">
			<h2 id="gj-history-title"><?php echo esc_html( $history_heading ); ?></h2>
			<div class="trip-history-copy" data-trip-history="">
				<?php echo wp_kses_post( wpautop( $history ) ); ?>
			</div>
			<div class="guide-links" data-trip-history-source="">
				<?php
if ( gj_destination_has_content( $history ) ) : ?>
				<a href="<?php echo esc_url( $history_source_url ); ?>" target="_blank" rel="noopener">
	<?php echo esc_html( $history_source_title ); ?>
				</a>
<?php endif; ?>

			</div>
		</section>
		<?php endif;

if ( $video_url ) : ?>
		<section aria-labelledby="gj-vlog-heading" id="gj-vlog-title">
			<h2 id="gj-vlog-heading"><?php echo esc_html( $video_title ); ?></h2>
			<?php if ( $video_intro ) : ?>
			<p><?php echo esc_html( $video_intro ); ?></p>
			<?php endif; ?>
			<div class="trip-vlog-player consent-embed consent-video">
				<div class="consent-placeholder">
					<p><?php esc_html_e( 'This video loads after you accept optional embedded content.', 'ghumnajaun' ); ?></p>
					<button data-cookie-preferences="" type="button">
						<?php esc_html_e( 'Cookie preferences', 'ghumnajaun' ); ?>
					</button>
				</div>
				<iframe
					allow="encrypted-media; picture-in-picture; fullscreen"
					allowfullscreen=""
					data-consent-src="<?php echo esc_url( $video_url ); ?>"
					hidden=""
					loading="lazy"
					referrerpolicy="strict-origin-when-cross-origin"
					title="<?php echo esc_attr( get_the_title() . ' video on YouTube' ); ?>"
				></iframe>
			</div>
		</section>
		<?php endif;

?>
