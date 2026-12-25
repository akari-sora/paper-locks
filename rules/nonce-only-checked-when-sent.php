<?php
function notes_save() {
	// ruleid: nonce-only-checked-when-sent
	if ( isset( $_POST['notes_nonce'] ) && ! wp_verify_nonce( sanitize_key( $_POST['notes_nonce'] ), 'notes' ) ) {
		wp_die( 'Expired' );
	}
	update_option( 'notes_title', sanitize_text_field( wp_unslash( $_POST['title'] ) ) );
}

function notes_save_repaired() {
	// ok: nonce-only-checked-when-sent
	if ( ! isset( $_POST['notes_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['notes_nonce'] ), 'notes' ) ) {
		wp_die( 'Expired' );
	}
	update_option( 'notes_title', sanitize_text_field( wp_unslash( $_POST['title'] ) ) );
}

function notes_save_in_two_steps() {
	if ( empty( $_POST['notes_nonce'] ) ) {
		wp_die( 'No nonce' );
	}
	// ok: nonce-only-checked-when-sent
	if ( isset( $_POST['notes_nonce'] ) && ! wp_verify_nonce( sanitize_key( $_POST['notes_nonce'] ), 'notes' ) ) {
		wp_die( 'Expired' );
	}
	update_option( 'notes_title', sanitize_text_field( wp_unslash( $_POST['title'] ) ) );
}

function notes_save_in_a_chain() {
	if ( ! isset( $_POST['notes_nonce'] ) ) {
		return;
		// ok: nonce-only-checked-when-sent
	} elseif ( isset( $_POST['notes_nonce'] ) && ! wp_verify_nonce( sanitize_key( $_POST['notes_nonce'] ), 'notes' ) ) {
		wp_die( 'Expired' );
	} else {
		update_option( 'notes_title', sanitize_text_field( wp_unslash( $_POST['title'] ) ) );
	}
}
