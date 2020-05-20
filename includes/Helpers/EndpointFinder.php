<?php

namespace RestRoutes\Helpers;

use RestRoutes\Models\Route;

class EndpointFinder {

	public function getByMethod( Route $route, $method ) {
		foreach( $route->getEndpoints() as $endpoint ) {
			if ( $endpoint->getMethod() === $method ) {
				return $endpoint;
			}
		}

		return null;
	}
}