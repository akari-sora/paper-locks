<?php
class Notes_Api {
	public function routes() {
		register_rest_route( 'notes/v1', '/export', array(
			'callback'            => array( $this, 'export' ),
			// ruleid: rest-permission-returns-response
			'permission_callback' => array( $this, 'check_permission' ),
		) );
		register_rest_route( 'notes/v1', '/import', array(
			'callback'            => array( $this, 'import' ),
			// ruleid: rest-permission-returns-response
			'permission_callback' => function () {
				if ( ! current_user_can( 'manage_options' ) ) {
					return new WP_REST_Response( array( 'error' => 'no' ), 403 );
				}
				return true;
			},
		) );
		register_rest_route( 'notes/v1', '/read', array(
			'callback'            => array( $this, 'export' ),
			// ok: rest-permission-returns-response
			'permission_callback' => array( $this, 'check_access' ),
		) );
		register_rest_route( 'notes/v1', '/count', array(
			'callback'            => function () {
				// ok: rest-permission-returns-response
				return rest_ensure_response( array( 'count' => 3 ) );
			},
			'permission_callback' => function () {
				return current_user_can( 'read' );
			},
		) );
	}

	public function check_permission( $request ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return new WP_REST_Response( array( 'error' => 'Not allowed' ), 401 );
		}
		return true;
	}

	public function check_access( $request ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			// ok: rest-permission-returns-response
			return new WP_Error( 'rest_forbidden', 'Not allowed', array( 'status' => 401 ) );
		}
		return true;
	}

	public function export( $request ) {
		// ok: rest-permission-returns-response
		return new WP_REST_Response( array( 'notes' => array() ), 200 );
	}
}
