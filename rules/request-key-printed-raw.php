<?php
function notes_keep_fields() {
	foreach ( $_POST as $name => $value ) {
		// ruleid: request-key-printed-raw
		echo '<input type="hidden" name="' . $name . '" value="' . esc_attr( $value ) . '">';
	}
	foreach ( $_POST as $name => $value ) {
		// ok: request-key-printed-raw
		echo '<input type="hidden" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '">';
	}
}
