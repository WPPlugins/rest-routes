<?php

namespace RestRoutes\Menu;

use RestRoutes\REST\CustomRoutes;

class Admin {

	public function register_hooks() {
		add_action( 'admin_menu', array( $this, 'add_menus' ) );
		add_action('admin_menu',  array( $this, 'fix_routes_link' ) );
	}

	public function add_menus() {
		add_menu_page(
			'Rest Routes Pro',
			'Rest Routes Pro',
			'manage_options',
			'rest-routes-main',
            array( $this, 'main' ),
			'dashicons-share',
			6
		);

		add_submenu_page( 'rest-routes-main', 'Rest Routes Pro: Routes', 'Routes',
			'manage_options', 'my-routes', 'my-routes-callback' );
		add_submenu_page( 'rest-routes-main', 'Rest Routes Pro: Add New Route', 'Add New Route',
			'manage_options', 'rest-routes-add-new', array( $this, 'render' ) );
		add_submenu_page( null, 'Rest Routes Pro: Edit Route', 'Rest Routes Pro: Edit Route',
		                  'manage_options', 'edit-rest-route', array( $this, 'render' ) );
	}

	public function render() {
		echo '<div id="root" class="rest-routes-app"></div>';
	}

	public function main() {
	    $content = '
          <div class="wrap">
              <h1>Welcome to Rest Routes!</h1>
              <a class="button button-primary button-hero" href="'. admin_url( 'edit.php' ).'?post_type=' . CustomRoutes::ROUTE_CPT .'">My Routes</a>
              <a class="button button-secondary button-hero" href="'. admin_url( 'admin.php' ).'?page=rest-routes-add-new">Add New Route</a>
          </div>
        ';
	    echo $content;
    }

	function fix_routes_link() {
		global $submenu;
        $submenu['rest-routes-main'][1][2] = admin_url( 'edit.php' ).'?post_type=' . CustomRoutes::ROUTE_CPT;
        $submenu['rest-routes-main'][0][0] = 'Dashboard';
		return $submenu;
	}
}