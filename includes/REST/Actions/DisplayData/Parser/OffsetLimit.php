<?php

namespace RestRoutes\REST\Actions\DisplayData\Parser;

use RestRoutes\REST\Actions\ICallbackParser;
use RestRoutes\REST\Actions\IRouteCallback;

class OffsetLimit implements ICallbackParser {

	public function parse( array $args, \WP_REST_Request $request_data, array $data ) {
		if ( isset( $data['offset'] ) ) {
			$args = $this->buildOffsetLimit( $args, $request_data, $data['offset'], 'offset' );
		}

		if ( isset( $data['limit'] ) ) {
			$args = $this->buildOffsetLimit( $args, $request_data, $data['limit'], 'posts_per_page' );
		}

		return $args;
	}

	private function buildOffsetLimit( $args, \WP_REST_Request $data, $fields, $field ) {
		$value = $data->get_param( $fields[0]['fields'][2]['value'] );

		if ( $fields[0]['fields'][ IRouteCallback::SOURCE_TYPE ]['value'] === 'fixedValue' ) {
			$value = $fields[0]['fields'][ IRouteCallback::FIXED_VALUE ]['value'];
		}

		$args[ $field ] = $value;

		return $args;
	}
}