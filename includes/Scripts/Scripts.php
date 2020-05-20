<?php

namespace RestRoutes\Scripts;

use RestRoutes\Capabilities\CapList;
use RestRoutes\REST\CustomRoutes;

class Scripts {

	private $cap_list;

	public function __construct( CapList $cap_list ) {
		$this->cap_list = $cap_list;
	}

	public function register_hooks() {
		if ( isset( $_GET['page'] ) && in_array( $_GET['page'], array( 'rest-routes-add-new', 'edit-rest-route' ) ) ) {
			add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_resources' ) );
		}

		if ( isset( $_GET['page'] ) && $_GET['page'] === 'rest-routes-license' ) {
			add_action( 'admin_enqueue_scripts', array( $this, 'enqeue_license_resources' ) );
		}
	}

	public function enqeue_license_resources() {
		wp_enqueue_script( 'rest-routes-license', REST_ROUTES_PLUGIN_URL . '/dist/js/license/app.js', array( 'wp-api' ), false, true );
		wp_enqueue_style( 'rest-routes-license', REST_ROUTES_PLUGIN_URL . '/dist/css/license/styles.css' );
	}

	public function enqueue_resources() {
		wp_enqueue_script( 'custom-route', REST_ROUTES_PLUGIN_URL . '/dist/js/custom-route/app.js', array( 'wp-api' ), false, true );
		wp_enqueue_style( 'custom-route', REST_ROUTES_PLUGIN_URL . '/dist/css/custom-route/styles.css' );
		wp_localize_script( 'custom-route', 'capList', $this->cap_list->get() );
		wp_localize_script( 'custom-route', 'postTypes', array_values( get_post_types() ) );

		if ( 'edit-rest-route' === $_GET['page'] ) {
			wp_localize_script( 'custom-route', 'routeSettings', get_post_meta( $_GET['id'], CustomRoutes::ROUTE_SETTINGS ) );
			wp_localize_script( 'custom-route', 'routeId', $_GET['id'] );
		}
	}
}