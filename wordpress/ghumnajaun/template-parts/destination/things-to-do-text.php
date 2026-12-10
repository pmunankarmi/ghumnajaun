<?php
/** Optional text-only activities, immediately before History. @package Ghumnajaun */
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
	<div><?php echo wpautop( esc_html( $intro ) ); ?></div>
	<?php endif; ?>
	<?php foreach ( $activities as $index => $activity ) : ?>
	<article class="trip-text-activity">
		<h3><?php echo esc_html( ( $index + 1 ) . '. ' . $activity['activity_title'] ); ?></h3>
		<div><?php echo wpautop( esc_html( $activity['activity_description'] ) ); ?></div>
	</article>
	<?php endforeach; ?>
</section>
