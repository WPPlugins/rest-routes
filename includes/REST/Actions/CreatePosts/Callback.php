<?php

namespace RestRoutes\REST\Actions\CreatePosts;

use RestRoutes\Helpers\EndpointFinder;
use RestRoutes\Helpers\RouteFactory;
use RestRoutes\REST\Actions\CreatePosts\Handler\CustomFields;
use RestRoutes\REST\Actions\CreatePosts\Handler\Taxonomies;
use RestRoutes\REST\Actions\IRouteCallback;

class Callback implements IRouteCallback {

	public function getCallback( \WP_REST_Request $data ) {
		$route    = ( new RouteFactory() )->create( $data->get_route() );
		$endpoint = ( new EndpointFinder() )->getByMethod( $route, $data->get_method() );

		if ( ! $endpoint ) {
			return null;
		}

		do_action( 'rest_routes_before_create_posts_callback', $data, $endpoint );

		foreach ( $endpoint->getCreatePost() as $createPost ) {
			$post_id = ( new PostCreation() )->create( $createPost, $data );

			( new Taxonomies() )->run( $createPost, $data, $post_id );
			( new CustomFields() )->run( $createPost, $data, $post_id );
		}

		do_action( 'rest_routes_after_create_posts_callback', $data, $endpoint );

		wp_send_json_success();
	}
}