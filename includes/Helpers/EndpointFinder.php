<?php

namespace RestRoutes\Helpers;

use RestRoutes\Models\Route;

class EndpointFinder
{

    public function getByMethod($route, $method)
    {
        $routeObject = (new RouteFactory())->create($route);
        foreach ($routeObject->getEndpoints() as $endpoint) {
            if (false !== strpos($endpoint->getMethod(), $method)) {
                return $endpoint;
            }
        }

        return null;
    }
}
