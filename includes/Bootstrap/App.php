<?php

namespace RestRoutes\Bootstrap;

use RestRoutes\Capabilities\CapList;
use RestRoutes\Notices\License;
use RestRoutes\PostType\PostLinks;
use RestRoutes\PostType\Registration;
use RestRoutes\REST\CustomRoutes;
use RestRoutes\REST\NewRoute;

class App {

	public function init() {
		$admin_menu = new \RestRoutes\Menu\Admin();
		$admin_menu->register_hooks();

		$add_new_route_scripts = new \RestRoutes\Scripts\Scripts( new CapList() );
		$add_new_route_scripts->register_hooks();

		$rest_add_new_route = new NewRoute();
		$rest_add_new_route->register_hooks();

		$custom_routes = new CustomRoutes();
		$custom_routes->register_hooks();

		$postTypeRegistration = new Registration();
		$postTypeRegistration->register_hooks();

		$editPostLink = new PostLinks();
		$editPostLink->register_hooks();
	}
}