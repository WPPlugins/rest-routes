<?php

namespace RestRoutes\Helpers;

use RestRoutes\Models\Endpoint;
use RestRoutes\Models\Parameter;
use RestRoutes\Models\Route;
use RestRoutes\REST\Actions\RouteCallbackFactory;
use RestRoutes\REST\CustomRoutes;

class RouteFactory {

	public function create( $route = null, $routePost = null ) {
		if ( ! $route && ! $routePost ) {
			throw new \InvalidArgumentException( 'Route name or route post must be passed.' );
		}

		$route_post = $routePost ? $routePost : get_posts( array( 'title' => $route, 'post_type' => CustomRoutes::ROUTE_CPT ) );
		$route_obj  = new Route();

		if ( is_array( $route_post ) && isset( $route_post[0] ) ) {
			$route_post = $route_post[0];
		}

		$settings   = get_post_meta( $route_post->ID, CustomRoutes::ROUTE_SETTINGS, true );

		$route_obj->setEndpoints( $this->getEndpoints( $settings ) );
		$route_obj->setNamespace( $settings['namespace'] );
		$route_obj->setRestBase( $settings['routeName'] );
		$route_obj->setEnabled( $settings['enabled'] );

		return $route_obj;
	}

	private function getEndpoints( $settings ) {
		$endpoints = array();

		foreach ( $settings['endpoints'] as $endpoint ) {

			$endpoint_obj = new Endpoint();
			$endpoint_obj->setMethod( $endpoint['method'] );
			$endpoint_obj->setCapability( $endpoint['capability'] );
			$endpoint_obj->setParameters( $this->getParameters( $endpoint['parameters'] ) );
			$endpoint_obj->setAction( $endpoint['action'] );

			if ( 'create_post' === $endpoint_obj->getAction() ) {
				$endpoint_obj->setCreatePost( $endpoint['createPosts'] );
			}

			if ( 'display_data' === $endpoint_obj->getAction() ) {
				$endpoint_obj->setDisplayData( $endpoint['displayData'] );
			}

			$endpoint_obj->setEnabled( $endpoint['enabled'] );

			$endpoint_obj->setCallback( array( ( new RouteCallbackFactory() )->create( $endpoint['action'] ), 'getCallback' ) );
			$endpoint_obj->setPermissionCallback( isset( $endpoint['capability'] ) ? function() use ( $endpoint ) {
				return $endpoint['capability'] !== 'all' ? current_user_can( $endpoint['capability'] ) : true;
			} : '' );

			$endpoints[] = $endpoint_obj;

		}

		return $endpoints;
	}

	private function getParameters( $parameters ) {
		$parameters_obj = array();

		foreach ( $parameters as $parameter ) {
			$parameter_obj = new Parameter();
			$parameter_obj->setType( $parameter['type'] );
			$parameter_obj->setRequired( $parameter['required'] );
			$parameter_obj->setDefault( $parameter['default'] );
			$parameter_obj->setName( $parameter['name'] );

			if ( isset( $parameter['type'] ) ) {
				if ( 'number' === $parameter['type'] ) {
					$parameter_obj->setValidateCallback( function( $param ) {
						return is_numeric( $param );
					} );
				} elseif ( 'boolean' === $parameter['type'] ) {
					$parameter_obj->setValidateCallback( function( $param ) {
						return in_array( $param, array( 'true', 'false' ) );
					} );
				}
			}
			$parameters_obj[] = $parameter_obj;
		}

		return $parameters_obj;
	}
}