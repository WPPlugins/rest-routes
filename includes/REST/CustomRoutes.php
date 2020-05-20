<?php

namespace RestRoutes\REST;

use RestRoutes\Helpers\RoutesCollection;

class CustomRoutes {

	const ROUTE_CPT      = 'rest-route';
	const ROUTE_SETTINGS = 'rest_route_settings';

	public function register_hooks() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	public function register_routes() {
		$routes = ( new RoutesCollection() )->get();

		foreach ( $routes as $route ) {

			if ( ! $route->getEnabled() ) {
				continue;
			}

			$args = [];
			foreach ( $route->getEndpoints() as $endpoint ) {

				if ( ! $endpoint->getEnabled() ) {
					continue;
				}

				$parameters = array();

				foreach ( $endpoint->getParameters() as $parameter ) {
					$parameters[ $parameter->getName() ] = array(
						'default'           => $parameter->getDefault(),
						'required'          => $parameter->getRequired(),
						'validate_callback' => $parameter->getValidateCallback(),
					);
				}

				$args[] = array(
					'methods'             => $endpoint->getMethod(),
					'args'                => $parameters,
					'permission_callback' => $endpoint->getPermissionCallback(),
					'callback'            => $endpoint->getCallback(),
				);
			}

			register_rest_route( $route->getNamespace(), '/' . $route->getRestBase(), $args );
		}
	}

	public function create_post_callback() {
		return array( 'action' => 'create_post' );
	}

	public function display_data_callback() {
		return array( 'action' => 'display_data' );
	}
}