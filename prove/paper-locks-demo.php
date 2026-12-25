<?php
/**
 * Plugin Name: paper-locks demo
 * Description: Eight checks that do nothing, each beside its repair. For a throwaway site on your own machine only: it is broken on purpose.
 *
 * Every pair does the same harmless thing, it answers "OPEN" when the visitor got past the check. prove.sh asks as a
 * visitor who is not signed in and sends nothing that a stranger could not send.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** What stands behind each lock. */
function pl_open() {
	return 'OPEN';
}

function pl_done( $text ) {
	header( 'Content-Type: text/plain' );
	echo $text;
	exit;
}

// 1. A refusal that WordPress does not take for one.
add_action( 'rest_api_init', function () {
	foreach ( array( 'broken', 'repaired' ) as $kind ) {
		register_rest_route( 'paper-locks/v1', "/response/$kind", array(
			'methods'             => 'GET',
			'callback'            => 'pl_open',
			'permission_callback' => "pl_permission_$kind",
		) );
	}
} );

function pl_permission_broken() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return new WP_REST_Response( array( 'message' => 'Not allowed' ), 401 );
	}
	return true;
}

function pl_permission_repaired() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return new WP_Error( 'rest_forbidden', 'Not allowed', array( 'status' => 401 ) );
	}
	return true;
}

// The others answer at /wp-admin/admin-ajax.php?action=pl_<name>_<kind>, for signed-in and signed-out visitors.
foreach ( array( 'nonce', 'unused', 'is_admin', 'redirect', 'hash', 'sql', 'key' ) as $pl_name ) {
	foreach ( array( 'broken', 'repaired' ) as $pl_kind ) {
		add_action( "wp_ajax_nopriv_pl_{$pl_name}_{$pl_kind}", "pl_{$pl_name}_{$pl_kind}" );
		add_action( "wp_ajax_pl_{$pl_name}_{$pl_kind}", "pl_{$pl_name}_{$pl_kind}" );
	}
}

// 2. A nonce that is only checked when the visitor sends one.
function pl_nonce_broken() {
	if ( isset( $_GET['n'] ) && ! wp_verify_nonce( sanitize_key( $_GET['n'] ), 'pl' ) ) {
		pl_done( 'refused' );
	}
	pl_done( pl_open() );
}

function pl_nonce_repaired() {
	if ( ! isset( $_GET['n'] ) || ! wp_verify_nonce( sanitize_key( $_GET['n'] ), 'pl' ) ) {
		pl_done( 'refused' );
	}
	pl_done( pl_open() );
}

// 3. A check whose answer nobody reads.
function pl_unused_broken() {
	check_ajax_referer( 'pl', 'n', false );
	pl_done( pl_open() );
}

function pl_unused_repaired() {
	check_ajax_referer( 'pl', 'n' );
	pl_done( pl_open() );
}

// 4. is_admin() asks where the request goes, not who sends it.
function pl_is_admin_broken() {
	if ( ! is_admin() ) {
		pl_done( 'refused' );
	}
	pl_done( pl_open() );
}

function pl_is_admin_repaired() {
	if ( ! current_user_can( 'manage_options' ) ) {
		pl_done( 'refused' );
	}
	pl_done( pl_open() );
}

// 5. A redirect is a header, the code goes on.
function pl_redirect_broken() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_safe_redirect( home_url() );
	}
	pl_done( pl_open() );
}

function pl_redirect_repaired() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_safe_redirect( home_url() );
		exit;
	}
	pl_done( pl_open() );
}

// 6. '0' == '0e215962' is true: both are numbers, and both are zero. (md5( '240610708' ) begins with 0e and has digits only.)
function pl_hash_broken() {
	pl_done( $_GET['hash'] == md5( '240610708' ) ? pl_open() : 'refused' );
}

function pl_hash_repaired() {
	pl_done( hash_equals( md5( '240610708' ), (string) $_GET['hash'] ) ? pl_open() : 'refused' );
}

// 7. esc_sql() guards quotes, and there are none.
function pl_sql_broken() {
	global $wpdb;
	$rows = $wpdb->get_col( "SELECT option_id FROM {$wpdb->options} WHERE option_id = " . esc_sql( $_GET['id'] ) );
	pl_done( count( $rows ) > 1 ? pl_open() : 'refused' );
}

function pl_sql_repaired() {
	global $wpdb;
	$rows = $wpdb->get_col( $wpdb->prepare( "SELECT option_id FROM {$wpdb->options} WHERE option_id = %d", $_GET['id'] ) );
	pl_done( count( $rows ) > 1 ? pl_open() : 'refused' );
}

// 8. The value is escaped, its name is not.
function pl_key_broken() {
	$html = '';
	foreach ( $_GET as $name => $value ) {
		$html .= '<input type="hidden" name="' . $name . '" value="' . esc_attr( $value ) . '">';
	}
	pl_done( false !== strpos( $html, '"><b>' ) ? pl_open() : 'refused' );
}

function pl_key_repaired() {
	$html = '';
	foreach ( $_GET as $name => $value ) {
		$html .= '<input type="hidden" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '">';
	}
	pl_done( false !== strpos( $html, '"><b>' ) ? pl_open() : 'refused' );
}
