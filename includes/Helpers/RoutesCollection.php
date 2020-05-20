<?php

namespace RestRoutes\Helpers;

use RestRoutes\Models\Route;
use RestRoutes\REST\CustomRoutes;

class RoutesCollection {

	/**
	 * @return Route[]
	 */
	public function get() {
		$routes_posts = get_posts( array( 'post_type' => CustomRoutes::ROUTE_CPT ) );
		$routes = array();

		foreach ( $routes_posts as $route_post ) {
			$routes[] = ( new RouteFactory() )->create( null, $route_post );
		}

		return $routes;
	}
}