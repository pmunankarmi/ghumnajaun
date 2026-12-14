<?php
/** Optional editor-authored activities, immediately before History. @package Ghumnajaun */
defined( 'ABSPATH' ) || exit;
$activities = $args['activities'] ?? array();
$intro = $args['intro'] ?? '';
if ( ! $activities && trim( (string) $intro ) === '' ) {
	return;
}
$heading = get_field( 'activities_heading', get_the_ID() ) ?: __( 'Things to do', 'ghumnajaun' );
?>
<section id="gj-experiences" aria-labelledby="gj-experiences-title">
	<h2 id="gj-experiences-title"><?php echo esc_html( $heading ); ?></h2>
	<?php if ( $intro ) : ?>
	<div class="wp-content"><?php echo wp_kses_post( wpautop( $intro ) ); ?></div>
	<?php endif; ?>
	<?php foreach ( $activities as $index => $activity ) : ?>
	<article class="trip-text-activity">
		<h3><?php echo esc_html( ( $index + 1 ) . '. ' . $activity['activity_title'] ); ?></h3>
		<div class="wp-content"><?php echo wp_kses_post( wpautop( $activity['activity_description'] ) ); ?></div>
	</article>
	<?php endforeach; ?>
</section>
