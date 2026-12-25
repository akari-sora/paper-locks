<?php
function notes_delete() {
	// ruleid: check-result-unused
	check_ajax_referer( 'notes', 'nonce', false );
	// ruleid: check-result-unused
	current_user_can( 'delete_posts' );
	wp_delete_post( absint( $_POST['id'] ) );
}

function notes_delete_repaired() {
	// ok: check-result-unused
	check_ajax_referer( 'notes', 'nonce' );
	// ok: check-result-unused
	if ( ! current_user_can( 'delete_posts' ) ) {
		wp_send_json_error( null, 403 );
	}
	wp_delete_post( absint( $_POST['id'] ) );
}

function notes_may() {
	// ok: check-result-unused
	return current_user_can( 'edit_posts' );
}

function notes_flags() {
	// ok: check-result-unused
	$admin = current_user_can( 'manage_options' );
	// ok: check-result-unused
	$valid = isset( $_POST['n'] ) && wp_verify_nonce( sanitize_key( $_POST['n'] ), 'notes' );
	return array( $admin, $valid );
}
