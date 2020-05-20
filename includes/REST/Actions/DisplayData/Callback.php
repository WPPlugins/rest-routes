<?php

namespace RestRoutes\REST\Actions\DisplayData;

use RestRoutes\Helpers\EndpointFinder;
use RestRoutes\Helpers\RouteFactory;
use RestRoutes\REST\Actions\DisplayData\Parser\CustomFields;
use RestRoutes\REST\Actions\DisplayData\Parser\DefaultFields;
use RestRoutes\REST\Actions\DisplayData\Parser\OffsetLimit;
use RestRoutes\REST\Actions\DisplayData\Parser\Ordering;
use RestRoutes\REST\Actions\DisplayData\Parser\Output;
use RestRoutes\REST\Actions\DisplayData\Parser\Taxonomies;
use RestRoutes\REST\Actions\IRouteCallback;

class Callback implements IRouteCallback {

	public function getCallback( \WP_REST_Request $data ) {
		$route    = ( new RouteFactory() )->create( $data->get_route() );
		$endpoint = ( new EndpointFinder() )->getByMethod( $route, $data->get_method() );

		if ( ! $endpoint ) {
			return null;
		}

		$args = array();

		foreach ( $endpoint->getDisplayData() as $displayData ) {
			$args = ( new DefaultFields() )->parse( $args, $data, $displayData );
			$args = ( new OffsetLimit() )->parse( $args, $data, $displayData );
			$args = ( new Taxonomies() )->parse( $args, $data, $displayData );
			$args = ( new CustomFields() )->parse( $args, $data, $displayData );
			$args = ( new Ordering() )->parse( $args, $data, $displayData );
		}

		$args = apply_filters( 'rest_routes_display_posts_args', $args, $data, $endpoint );
		$query   = new \WP_Query( $args );
		$results = ( new Output() )->parse( $endpoint->getDisplayData()[0], $query->get_posts() );

		return apply_filters( 'rest_routes_display_posts_results', $results, $data, $endpoint );
	}
}