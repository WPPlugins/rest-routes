<?php

namespace RestRoutes\REST\Actions\CreatePosts;

class PostCreation {

	public function create( $data, \WP_REST_Request $request_data ) {
		$defaultFields = array();
		foreach ( $data['defaultFields'] as $defaultField ) {
			$value = '';
			foreach ( $defaultField['fields'] as $field ) {
				if ( ! $value ) {
					if ( $field['id'] === 'source' ) {
						if ( $field['value'] === 'fixedValue' ) {
							$value = $defaultField['fields'][1]['value'];
						} elseif ( $field['value'] === 'parameter' ) {
							$value = $request_data->get_param( $defaultField['fields'][2]['value'] );
						}
					}
				}
			}

			$defaultFields[ $defaultField['name'] ] = $value;
		}

		return wp_insert_post( $defaultFields );
	}
}