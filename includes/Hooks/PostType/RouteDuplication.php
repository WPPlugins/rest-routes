<?php

declare(strict_types=1);

namespace RestRoutes\Hooks\PostType;

if (! defined('ABSPATH')) {
    exit;
}

use RestRoutes\Hooks\IHook;
use RestRoutes\Hooks\REST\CustomRoutes;

class RouteDuplication implements IHook
{
    public function registerHooks()
    {
        add_filter(
            'post_row_actions',
            array($this, 'duplicateRouteLink'),
            10,
            2
        );
        add_action(
            'admin_action_rest_routes_duplicate_route',
            array($this, 'duplicateRoute')
        );
    }

    public function duplicateRouteLink($actions, $post)
    {
        if (
            current_user_can('manage_options')
            && $post->post_type === CustomRoutes::ROUTE_CPT
        ) {
            $actions['duplicate'] = '<a href="'
                . esc_url(wp_nonce_url(
                    'admin.php?action=rest_routes_duplicate_route&post=' . absint($post->ID),
                    basename(__FILE__),
                    'duplicate_nonce'
                ))
                . '" title="' . esc_attr__('Duplicate this item', 'rest-routes') . '" rel="permalink">'
                . esc_html__('Duplicate', 'rest-routes') . '</a>';
        }

        return $actions;
    }

    public function duplicateRoute()
    {
        if (! current_user_can('manage_options')) {
            wp_die(esc_html__('Sorry, you are not allowed to duplicate routes.', 'rest-routes'));
        }

        if (
            ! (isset($_GET['post']) || isset($_POST['post'])
            || (isset($_REQUEST['action'])
                && 'rd_duplicate_post_as_draft' == $_REQUEST['action']))
        ) {
            wp_die(
                esc_html__(
                    'No post to duplicate has been supplied!',
                    'rest-routes'
                )
            );
        }

        if (
            ! isset($_GET['duplicate_nonce'])
            || ! wp_verify_nonce(
                sanitize_text_field(wp_unslash($_GET['duplicate_nonce'])),
                basename(__FILE__)
            )
        ) {
            return;
        }

        $post_id = (isset($_GET['post']) ? absint($_GET['post'])
            : absint($_POST['post']));
        $post    = get_post($post_id);

        if (! $post || $post->post_type !== CustomRoutes::ROUTE_CPT) {
            wp_die(esc_html__('Invalid route to duplicate.', 'rest-routes'));
        }

        $current_user    = wp_get_current_user();
        $new_post_author = $current_user->ID;

        $args = array(
            'comment_status' => $post->comment_status,
            'ping_status'    => $post->ping_status,
            'post_author'    => $new_post_author,
            'post_content'   => $post->post_content,
            'post_excerpt'   => $post->post_excerpt,
            'post_name'      => $post->post_name,
            'post_parent'    => $post->post_parent,
            'post_password'  => $post->post_password,
            'post_status'    => 'draft',
            'post_title'     => $post->post_title,
            'post_type'      => $post->post_type,
            'to_ping'        => $post->to_ping,
            'menu_order'     => $post->menu_order
        );

        $new_post_id = wp_insert_post($args);
        update_post_meta(
            $new_post_id,
            CustomRoutes::ROUTE_SETTINGS,
            get_post_meta($post_id, CustomRoutes::ROUTE_SETTINGS, true)
        );
        wp_safe_redirect(
            admin_url(sprintf(
                'admin.php?page=edit-rest-route&id=%d',
                $new_post_id
            ))
        );
        exit;
    }
}
