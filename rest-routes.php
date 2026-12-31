<?php
/*
Plugin Name: Rest Routes – Custom Endpoints for the REST API
Plugin URI: https://www.restroutes.com
Description: Extend the WordPress REST API by creating unlimited advanced custom routes for your site.
Author: Rest Routes
Author URI: https://www.restroutes.com
Version: 5.6.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Text Domain: rest-routes

*/

use RestRoutes\Bootstrap\App;

if ( ! defined('ABSPATH')) {
    exit;
}

if (function_exists('rest_routes_fs')) {
    rest_routes_fs()->set_basename(false, __FILE__);
} else {
    if ( ! function_exists('rest_routes_fs')) {
        // Create a helper function for easy SDK access.
        function rest_routes_fs()
        {
            global $rest_routes_fs;

            if ( ! isset($rest_routes_fs)) {
                // Include Freemius SDK (Composer: freemius/wordpress-sdk).
                require_once dirname(__FILE__) . '/vendor/freemius/wordpress-sdk/start.php';
                $rest_routes_fs = fs_dynamic_init(array(
                    'id'               => '4240',
                    'slug'             => 'rest-routes',
                    'premium_slug'     => 'rest-routes-pro',
                    'type'             => 'plugin',
                    'public_key'       => 'pk_91e1555b869017df753cbef6c552a',
                    'is_premium' => false,
                    'premium_suffix'   => 'Pro',
                    'has_addons'       => false,
                    'has_paid_plans'   => true,
                    // Free/.org builds must stay WordPress.org compliant: Freemius
                    // disables its own updater when this is true and is_premium is false.
                    'is_org_compliant' => true,
                    'menu'             => array(
                        'slug'       => 'rest-routes-main',
                        'first-path' => 'plugins.php',
                    ),
                    'is_live'          => true,
                ));
            }

            return $rest_routes_fs;
        }

        // Init Freemius.
        rest_routes_fs();
        // Prefer the plugin's own icon over the SDK placeholder.
        rest_routes_fs()->add_filter('plugin_icon', function () {
            return dirname(__FILE__) . '/images/rest-routes.png';
        });
        // Signal that SDK was initiated.
        do_action('rest_routes_fs_loaded');
    }

    $rest_routes_plugin_url = untrailingslashit(plugin_dir_url(__FILE__));
    define('REST_ROUTES_PLUGIN_PATH', __DIR__);
    define('REST_ROUTES_PLUGIN_URL', $rest_routes_plugin_url);
    define('REST_ROUTES_TEXTDOMAIN', 'rest-routes');
    require_once REST_ROUTES_PLUGIN_PATH . '/vendor/autoload.php';
    $rest_routes_app = new App();
    $rest_routes_app->init();
}
