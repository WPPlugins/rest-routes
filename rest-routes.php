<?php

/*
Plugin Name: Rest Routes Pro
Plugin URI: http://www.restroutes.com
Description: Building custom endpoints for WP REST API made easy.
Author: WP Making
Version: 2.0.7

@fs_premium_only /dist/, /includes/, /vendor/
*/
if ( !defined( 'ABSPATH' ) ) {
    exit;
}

if ( function_exists( 'rrp_fs' ) ) {
    rrp_fs()->set_basename( true, __FILE__ );
} else {

    if ( !function_exists( 'rrp_fs' ) ) {
        // Create a helper function for easy SDK access.
        function rrp_fs()
        {
            global  $rrp_fs ;

            if ( !isset( $rrp_fs ) ) {
                // Include Freemius SDK.
                require_once dirname( __FILE__ ) . '/freemius/start.php';
                $rrp_fs = fs_dynamic_init( array(
                    'id'             => '4240',
                    'slug'           => 'rest-routes',
                    'premium_slug'   => 'rest-routes-pro',
                    'type'           => 'plugin',
                    'public_key'     => 'pk_91e1555b869017df753cbef6c552a',
                    'is_premium'     => true,
                    'premium_suffix' => 'Pro',
                    'has_addons'     => false,
                    'has_paid_plans' => true,
                    'menu'           => array(
                        'slug'           => 'rest-routes-main',
                        'override_exact' => true,
                        'first-path'     => 'plugins.php',
                        'support'        => false,
                    ),
                    'is_live'        => true,
                ) );
            }

            return $rrp_fs;
        }

        // Init Freemius.
        rrp_fs();
        // Signal that SDK was initiated.
        do_action( 'rrp_fs_loaded' );
    }


    if ( rrp_fs()->is__premium_only() ) {
        $rest_routes_url = untrailingslashit( plugin_dir_url( __FILE__ ) );
        define( 'REST_ROUTES_PLUGIN_PATH', __DIR__ );
        define( 'REST_ROUTES_PLUGIN_URL', $rest_routes_url );
        define( 'REST_ROUTES_TEXTDOMAIN', 'rest-routes' );
        require_once REST_ROUTES_PLUGIN_PATH . '/vendor/autoload.php';
        $rest_routes_pro = new \RestRoutes\Bootstrap\App();
        $rest_routes_pro->init();
    } else {
        define( 'WPRR_VERSION', '2.0.7' );
        define( 'WPRR_INC_PATH', dirname( __FILE__ ) . '/inc' );
        define( 'WPRR_PATH', dirname( __FILE__ ) );
        define( 'WPRR_FOLDER', basename( WPRR_PATH ) );
        define( 'WPRR_URL', plugins_url() . '/' . WPRR_FOLDER );
        define( 'REST_ROUTES_TEXTDOMAIN', 'rest-routes' );
        include_once WPRR_INC_PATH . '/' . 'wprr-restroutes.class.php';
        $RestRoutes = new RestRoutes();
    }

}