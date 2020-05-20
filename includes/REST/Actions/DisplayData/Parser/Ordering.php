<?php

namespace RestRoutes\REST\Actions\DisplayData\Parser;

use RestRoutes\REST\Actions\ICallbackParser;
use RestRoutes\REST\Actions\IRouteCallback;

class Ordering implements ICallbackParser {

	public function parse( array $args, \WP_REST_Request $request_data, array $data ) {
		if ( isset( $data['order'] ) ) {
			$args = $this->buildOrdering( $args, $request_data, $data['order'], 'order' );
		}

		if ( isset( $data['orderby'] ) ) {
			$args = $this->buildOrdering( $args, $request_data, $data['orderby'], 'orderby' );
		}

		return $args;
	}

	private function buildOrdering( $args, \WP_REST_Request $data, $fields, $field ) {
		$value = $data->get_param( $fields[0]['fields'][2]['value'] );

		if ( $fields[0]['fields'][ IRouteCallback::SOURCE_TYPE ]['value'] === 'fixedValue' ) {
			$value = $fields[0]['fields'][ IRouteCallback::FIXED_VALUE ]['value'];
		}

		$args[ $field ] = $value;

		return $args;
	}
}