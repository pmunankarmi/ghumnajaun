<?php
/** Editable visitor information, directly after the destination introduction. @package Ghumnajaun */
defined( 'ABSPATH' ) || exit;

$destination_id = get_the_ID();
$rows = array();

foreach ( get_field( 'quick_info', $destination_id ) ?: array() as $row ) {
	if ( trim( $row['quick_info_label'] ?? '' ) !== '' && trim( $row['quick_info_value'] ?? '' ) !== '' ) {
		$rows[] = $row;
	}
}

if ( ! $rows ) {
	return;
}
$heading = get_field( 'quick_info_heading', $destination_id ) ?: __( 'Quick Visitor Information', 'ghumnajaun' );
$note = get_field( 'quick_info_note', $destination_id );
?>
<section class="trip-visitor-information" aria-labelledby="gj-visitor-information-title">
    <h2 id="gj-visitor-information-title"><?php echo esc_html( $heading ); ?></h2>
    <table class="visitor-information-table">
        <thead>
            <tr>
                <th scope="col"><?php esc_html_e( 'Visitor Information', 'ghumnajaun' ); ?></th>
                <th scope="col"><?php esc_html_e( 'Details', 'ghumnajaun' ); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ( $rows as $row ) : ?>
            <tr>
                <th scope="row"><?php echo esc_html( $row['quick_info_label'] ); ?></th>
                <td><?php echo esc_html( $row['quick_info_value'] ); ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php if ( $note ) : ?>
    <p class="visitor-information-note"><?php echo esc_html( $note ); ?></p>
    <?php endif; ?>
</section>
