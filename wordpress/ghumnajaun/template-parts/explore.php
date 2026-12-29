<?php
/** Explore. @package Ghumnajaun */
defined( 'ABSPATH' ) || exit;
$data = gj_site_data();
$listing = gj_destination_listing( $data );
$page = gj_listing_page( $listing['names'] );
?>
<section class="body container-xl" data-screen="results">
	<div class="flex-heading" data-reveal="fade-up">
		<div>
			<p class="meta" id="gj-origin"><?php echo esc_html( $listing['origin'] ); ?></p>
			<h1 id="gj-results-title"><?php echo esc_html( $listing['title'] ); ?></h1>
		</div>
		<button
			aria-controls="gj-start-dialog"
			aria-haspopup="dialog"
			class="page-link"
			id="gj-change-start"
			type="button"
		>
			<?php esc_html_e( 'Change starting point', 'ghumnajaun' ); ?>
		</button>
	</div>
	<?php gj_archive_description(); ?>
	<div aria-label="Filter outings" class="chips" id="gj-filters">
		<?php echo gj_outing_filters_html(); ?>
	</div>
	<p aria-live="polite" data-reveal="fade-up" id="gj-count">
		<?php echo esc_html( gj_display_label( $page['total'] . ( $page['total'] === 1 ? ' place' : ' places' ) ) ); ?>
	</p>
	<p class="distance-note" id="gj-distance-note"><?php esc_html_e( 'Nearest first by approximate straight-line distance. Kathmandu Valley uses central Kathmandu.', 'ghumnajaun' ); ?></p>
	<div
		class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 g-4 place-row"
		id="gj-list"
	>
		<?php get_template_part( 'template-parts/cards/destinations', null, array( 'names' => $page['items'], 'data' => $data, 'distances' => $listing['distances'] ) ); ?>
		<?php if ( ! $page['total'] ) : ?>
			<p><?php echo esc_html( gj_query_text( 'q' ) ? __( 'No places match your search. Try a different name, area or activity.', 'ghumnajaun' ) : __( 'No places match this filter.', 'ghumnajaun' ) ); ?></p>
		<?php endif; ?>
	</div>
	<?php gj_listing_pagination( $page, 'gj-list' ); ?>
</section>

<dialog
	aria-labelledby="gj-start-title"
	class="search-dialog start-dialog"
	id="gj-start-dialog"
>
	<div class="search-dialog-heading">
		<h2 id="gj-start-title"><?php esc_html_e( 'Change starting point', 'ghumnajaun' ); ?></h2>
		<button
			aria-label="Close starting point"
			class="search-close"
			id="gj-start-close"
			type="button"
		>
			<svg aria-hidden="true" viewbox="0 0 24 24">
				<path d="m6 6 12 12M18 6 6 18"></path>
			</svg>
		</button>
	</div>
	<form action="<?php echo esc_url( gj_home_url( '/explore/' ) ); ?>" id="gj-start-form" method="get">
		<label for="gj-start-origin"><?php esc_html_e( 'Starting from', 'ghumnajaun' ); ?></label>
		<select autofocus="" id="gj-start-origin" name="from">
			<option value="Kathmandu Valley"><?php esc_html_e( 'Kathmandu Valley', 'ghumnajaun' ); ?></option>
			<option value="Kathmandu"><?php esc_html_e( 'Kathmandu', 'ghumnajaun' ); ?></option>
			<option value="Lalitpur"><?php esc_html_e( 'Lalitpur', 'ghumnajaun' ); ?></option>
			<option value="Bhaktapur"><?php esc_html_e( 'Bhaktapur', 'ghumnajaun' ); ?></option>
		</select>
		<p><?php esc_html_e( 'Your current search and filters will stay selected.', 'ghumnajaun' ); ?></p>
		<button class="primary" type="submit"><?php esc_html_e( 'Explore nearby', 'ghumnajaun' ); ?></button>
	</form>
</dialog>
