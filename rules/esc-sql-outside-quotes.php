<?php
function notes_find() {
	global $wpdb;
	// ruleid: esc-sql-outside-quotes
	$wpdb->get_results( "SELECT * FROM {$wpdb->prefix}notes WHERE id = " . esc_sql( $_GET['id'] ) );
	// ok: esc-sql-outside-quotes
	$wpdb->get_results( "SELECT * FROM {$wpdb->prefix}notes WHERE title = '" . esc_sql( $_GET['title'] ) . "'" );
	// ok: esc-sql-outside-quotes
	$wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}notes WHERE id = %d", $_GET['id'] ) );
}
