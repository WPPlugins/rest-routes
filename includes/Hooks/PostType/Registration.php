<?php

declare(strict_types=1);

namespace RestRoutes\Hooks\PostType;

if (! defined('ABSPATH')) {
    exit;
}

use RestRoutes\Hooks\IHook;
use RestRoutes\Hooks\REST\CustomRoutes;

class Registration implements IHook
{
    public function registerHooks()
    {
        add_action('init', array($this, 'registerPostType'));
    }

    public function registerPostType()
    {
        $labels = array(
            'name'               => _x('Routes', 'post type general name', 'rest-routes'),
            'singular_name'      => _x('Route', 'post type singular name', 'rest-routes'),
            'menu_name'          => _x('Routes', 'admin menu', 'rest-routes'),
            'name_admin_bar'     => _x('Route', 'add new on admin bar', 'rest-routes'),
            'add_new'            => _x('Add New', 'book', 'rest-routes'),
            'add_new_item'       => __('Add New Route', 'rest-routes'),
            'new_item'           => __('New Route', 'rest-routes'),
            'edit_item'          => __('Edit Route', 'rest-routes'),
            'view_item'          => __('View Route', 'rest-routes'),
            'all_items'          => __('All Routes', 'rest-routes'),
            'search_items'       => __('Search Routes', 'rest-routes'),
            'parent_item_colon'  => __('Parent Routes:', 'rest-routes'),
            'not_found'          => __('No routes found.', 'rest-routes'),
            'not_found_in_trash' => __('No routes found in Trash.', 'rest-routes')
        );

        $args = array(
            'labels'             => $labels,
            'description'        => __('Description.', 'rest-routes'),
            'public'             => false,
            'publicly_queryable' => false,
            'show_ui'            => true,
            'show_in_menu'       => false,
            'query_var'          => false,
            'rewrite'            => array('slug' => 'rest-routes'),
            'capability_type'    => 'post',
            'has_archive'        => true,
            'hierarchical'       => false,
            'menu_position'      => null,
            'supports'           => array('title')
        );

        /** @phpstan-ignore-next-line */
        register_post_type(CustomRoutes::ROUTE_CPT, $args);
    }
}
