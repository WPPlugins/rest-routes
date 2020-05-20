<?php

namespace RestRoutes\REST\Actions\CreatePosts\Handler;

interface IHandler {

	public function run( array $data, \WP_REST_Request $request_data, $post_id );
}