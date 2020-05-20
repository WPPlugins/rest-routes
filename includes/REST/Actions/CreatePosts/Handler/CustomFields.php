<?php

namespace RestRoutes\REST\Actions\CreatePosts\Handler;

class CustomFields implements IHandler {

	public function run( array $createPost, \WP_REST_Request $data, $post_id ) {
		foreach ( $createPost['customFields'] as $cf ) {
			$value = $data->get_param( $cf['fields'][3]['value'] );

			if ( $cf['fields'][0]['value'] === 'fixedValue' ) {
				$value = $cf['fields'][1]['value'];
			}

			update_post_meta( $post_id, $cf['fields'][2]['value'], $value );
		}
	}
}