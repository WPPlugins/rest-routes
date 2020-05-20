<?php

namespace RestRoutes\REST\Actions\CreatePosts\Handler;

class Taxonomies {

	public function run( $data, \WP_REST_Request $request_data, $post_id ) {
		foreach ( $data['taxonomies'] as $term ) {
			$value = $request_data->get_param( $term['fields'][4]['value'] );

			if ( $term['fields'][0]['value'] === 'fixedValue' ) {
				$value = $term['fields'][1]['value'];
			}

			$term_found = get_term_by( $term['fields'][3]['value'], $value, $term['fields'][2]['value'] );

			if ( ! $term_found ) {
				$term_found = wp_insert_term( $value, $term['fields'][2]['value'] );
			}

			wp_set_post_terms( $post_id, array( $term_found->term_id ), $term['fields'][2]['value'] );
		}
	}
}