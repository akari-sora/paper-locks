<?php
function notes_webhook( $order_id ) {
	// ruleid: hash-compared-loosely
	if ( $_GET['hash'] != substr( wp_hash( $order_id ), 0, 5 ) ) {
		wp_die( 'Wrong signature' );
	}
}

function notes_webhook_2( $order_id ) {
	$expected = md5( $order_id . get_option( 'notes_secret' ) );
	// ruleid: hash-compared-loosely
	if ( $_POST['sig'] == $expected ) {
		update_post_meta( $order_id, 'paid', 1 );
	}
}

function notes_webhook_repaired( $order_id ) {
	$expected = md5( $order_id . get_option( 'notes_secret' ) );
	// ok: hash-compared-loosely
	if ( hash_equals( $expected, (string) $_POST['sig'] ) ) {
		update_post_meta( $order_id, 'paid', 1 );
	}
}

function notes_webhook_3( $order ) {
	$given = sanitize_text_field( $_GET['hash'] );
	// ruleid: hash-compared-loosely
	if ( $given != Notes_Api::get_order_hash( $order ) ) {
		wp_die( 'Wrong signature' );
	}
}
