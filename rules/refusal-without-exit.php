<?php
function notes_export() {
	// ruleid: refusal-without-exit
	if ( ! current_user_can( 'export' ) ) {
		wp_safe_redirect( home_url() );
	}
	echo wp_json_encode( get_option( 'notes_all' ) );
}

function notes_export_repaired() {
	// ok: refusal-without-exit
	if ( ! current_user_can( 'export' ) ) {
		wp_safe_redirect( home_url() );
		exit;
	}
	echo wp_json_encode( get_option( 'notes_all' ) );
}

function notes_undo() {
	// ok: refusal-without-exit
	if ( wp_verify_nonce( sanitize_key( $_GET['n'] ), 'undo' ) ) {
		wp_safe_redirect( admin_url( 'admin.php?page=notes' ) );
	}
}

function notes_close() {
	if ( ! wp_verify_nonce( sanitize_key( $_GET['n'] ), 'close' ) ) {
		// ok: refusal-without-exit
		return wp_safe_redirect( wp_get_referer() );
	}
	update_option( 'notes_closed', 1 );
}
