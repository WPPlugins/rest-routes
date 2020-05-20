<?php

namespace RestRoutes\REST\Actions\DisplayData\Parser;

use RestRoutes\REST\Actions\ICallbackParser;
use RestRoutes\REST\Actions\IRouteCallback;

class DefaultFields implements ICallbackParser {

	public function parse( array $args, \WP_REST_Request $request_data, array $data ) {
		if ( ! $data['defaultFields'] ) {
			return $args;
		}

		$fields_to_convert_in_array = array(
			'post_parent__in',
			'post_parent__not_in',
			'post__in',
			'post__not_in',
			'post_name__in'
		);

		foreach ( $data['defaultFields'] as $defaultField ) {
			$value = $request_data->get_param( $defaultField['fields'][ IRouteCallback::PARAMETER_VALUE ]['value'] );

			if ( 'fixedValue' === $defaultField['fields'][ IRouteCallback::SOURCE_TYPE ]['value'] ) {
				$value = $defaultField['fields'][ IRouteCallback::FIXED_VALUE ]['value'];
			}

			if ( in_array( $defaultField['name'], $fields_to_convert_in_array, true ) ) {
				$value = explode( ',', $value );
			}

			$args[ $defaultField['name'] ] = $value;
		}

		return $args;
	}
}