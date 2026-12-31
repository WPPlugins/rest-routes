<?php

declare(strict_types=1);

namespace RestRoutes\Hooks\REST\Actions\EditPost;

if (! defined('ABSPATH')) {
    exit;
}

use RestRoutes\Helpers\EndpointFinder;
use RestRoutes\Hooks\REST\Actions\CreatePosts\Handler\CustomFields;
use RestRoutes\Hooks\REST\Actions\CreatePosts\Handler\Taxonomies;
use RestRoutes\Hooks\REST\Actions\EditPost\EditUser;
use WP_REST_Request;

class Callback
{
    private $endpointFinder;

    public function __construct(EndpointFinder $endpointFinder)
    {
        $this->endpointFinder = $endpointFinder;
    }

    public function getCallback(WP_REST_Request $data)
    {
        $endpoint = $this->endpointFinder->getByMethod(
            $data->get_route(),
            $data->get_method()
        );

        if (!$endpoint) {
            wp_send_json_error(['error' => __("Endpoint could not be found", 'rest-routes')]);
        }

        do_action('rest_routes_before_edit_posts', $data, $endpoint);

        $post_id = 0;

        foreach ($endpoint->getEditPost() as $editPost) {
            $post_id = (new EditPost())->edit($editPost, $data);

            if (!$post_id) {
                wp_send_json_error([
                    'error' => __('Post could not be updated', 'rest-routes'),
                ]);
            }

            $shouldRunTaxonomies = apply_filters(
                'rest_routes_should_process_tax_on_post_edit',
                true,
                $endpoint,
                $data,
                $post_id
            );

            if ($shouldRunTaxonomies) {
                (new Taxonomies())->run($editPost, $data, $post_id);
            }

            $shouldRunCustomFields = apply_filters(
                'rest_routes_should_process_cf_on_post_edit',
                true,
                $endpoint,
                $data,
                $post_id
            );

            if ($shouldRunCustomFields) {
                (new CustomFields())->run($editPost, $data, $post_id);
            }
        }

        do_action('rest_routes_after_edit_posts', $data, $endpoint, $post_id);

        $result = [
            'message' => __('Post updated', 'rest-routes'),
            'id'      => $post_id,
        ];

        wp_send_json_success(
            apply_filters(
                'rest_routes_edit_post_result',
                $result,
                $data,
                $endpoint,
                $post_id
            )
        );
    }
}
