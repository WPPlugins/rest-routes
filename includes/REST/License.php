<?php

namespace RestRoutes\REST;

class License {

	const OPTION_KEY = 'rest-routes-license-key';

	public function register_hooks() {
		add_action( 'rest_api_init', array( $this, 'register_route' ) );
	}

	public function register_route() {
		wp_localize_script( 'wp-api', 'wpApiSettings', array(
			'root'  => esc_url_raw( rest_url() ),
			'nonce' => wp_create_nonce( 'wp_rest' )
		) );

		register_rest_route( 'rest-routes/v2', 'activate', array(
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'activate' ),
				'permission_callback' => function () {
					return 'manage_options';
				},
			),
		) );

		register_rest_route( 'rest-routes/v2', 'get-license', array(
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get' ),
				'permission_callback' => function () {
					return 'manage_options';
				},
			),
		) );
	}

	public function activate( \WP_REST_Request $test ) {
		update_option( 'rest-routes-license-key', $test->get_param( 'key' ) );
	}

	public function get() {
		return get_option( self::OPTION_KEY );
	}
}