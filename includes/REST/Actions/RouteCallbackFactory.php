<?php

namespace RestRoutes\REST\Actions;

class RouteCallbackFactory {

	public function create( $action ) {
		switch ( $action ) {
			case 'create_post':
				return new \RestRoutes\REST\Actions\CreatePosts\Callback();
				break;
			case 'display_data':
				return new \RestRoutes\REST\Actions\DisplayData\Callback();
				break;
			default:
				throw new \InvalidArgumentException( sprintf( 'Invalid action passed: %s', $action ) );
		}
	}
}