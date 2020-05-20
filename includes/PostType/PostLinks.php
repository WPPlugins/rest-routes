<?php

namespace RestRoutes\PostType;

use RestRoutes\REST\CustomRoutes;

class PostLinks {

	public function register_hooks() {
		add_filter( 'get_edit_post_link', array( $this, 'add_edit_route_link' ), 10, 3 );
		add_filter( 'admin_url', array( $this, 'fix_add_new_route' ), 10, 3 );
	}

	public function add_edit_route_link( $link, $postId ) {
		if ( CustomRoutes::ROUTE_CPT === get_post_type( $postId ) ) {
			$link = admin_url( sprintf( 'admin.php?page=edit-rest-route&id=%d', $postId ) );
		}

		return $link;
	}

	public function fix_add_new_route( $link, $path ) {
		if ( $path === 'post-new.php?post_type=rest-route' ) {
			$link = admin_url( 'admin.php?page=rest-routes-add-new' );
		}

		return $link;
	}
}