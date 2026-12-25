<?php
add_action( 'wp_ajax_notes_reset', 'notes_reset' );
function notes_reset() {
	// ruleid: is-admin-as-permission
	if ( ! is_admin() ) {
		wp_die( 'Administrators only' );
	}
	delete_option( 'notes_title' );
}

function notes_reset_repaired() {
	// ok: is-admin-as-permission
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Administrators only' );
	}
	delete_option( 'notes_title' );
}

function notes_after_signup( $user_id ) {
	// ok: is-admin-as-permission
	if ( ! is_admin() ) {
		wp_set_current_user( $user_id );
		wp_set_auth_cookie( $user_id );
		wp_safe_redirect( home_url() );
		exit;
	}
}
