<?php

declare(strict_types=1);

namespace RestRoutes\Hooks\REST;

if (! defined('ABSPATH')) {
    exit;
}

use RestRoutes\Authoring\RouteRepository;
use RestRoutes\Capabilities\ManageRoutes;
use RestRoutes\Hooks\IHook;
use RestRoutes\Schema\RouteSettingsValidator;

class NewRoute extends \WP_REST_Controller implements IHook
{
    /** @var RouteSettingsValidator */
    private $validator;

    /** @var RouteRepository */
    private $repository;

    public function __construct(
        ?RouteSettingsValidator $validator = null,
        ?RouteRepository $repository = null
    ) {
        $this->namespace  = 'rest-routes/v2';
        $this->rest_base  = 'routes';
        $this->validator  = $validator ?: new RouteSettingsValidator();
        $this->repository = $repository ?: new RouteRepository();
    }

    public function registerHooks()
    {
        add_action('rest_api_init', array($this, 'registerRoute'));
    }

    public function registerRoute()
    {
        wp_localize_script(
            'wp-api',
            'wpApiSettings',
            array(
                'root'  => esc_url_raw(rest_url()),
                'nonce' => wp_create_nonce('wp_rest')
            )
        );

        register_rest_route(
            $this->namespace,
            '/' . $this->rest_base,
            array(
                array(
                    'methods'             => \WP_REST_Server::READABLE,
                    'callback'            => array($this, 'get_items'),
                    'permission_callback' => array(
                        $this,
                        'getItemsPermissionsCheck'
                    ),
                    'args'                => $this->get_collection_params(),
                ),
                array(
                    'methods'             => \WP_REST_Server::CREATABLE,
                    'callback'            => array($this, 'createItem'),
                    'permission_callback' => array(
                        $this,
                        'createItemPermissionsCheck'
                    ),
                    'args'                => $this->get_endpoint_args_for_item_schema(
                        \WP_REST_Server::CREATABLE
                    ),
                ),
                array(
                    'methods'             => array(
                        \WP_REST_Server::CREATABLE,
                        'GET'
                    ),
                    'callback'            => array($this, 'createItem'),
                    'permission_callback' => array(
                        $this,
                        'createItemPermissionsCheck'
                    ),
                    'args'                => $this->get_endpoint_args_for_item_schema(
                        \WP_REST_Server::CREATABLE
                    ),
                ),
                'schema' => array($this, 'get_public_item_schema'),
            )
        );
    }

    public function getItemsPermissionsCheck($request)
    {
        return ManageRoutes::permissionOrError(
            'rest_cannot_view_routes',
            __('Sorry, you are not allowed to view routes.', 'rest-routes')
        );
    }

    public function createItemPermissionsCheck($request)
    {
        return ManageRoutes::permissionOrError(
            'rest_cannot_create_route',
            __('Sorry, you are not allowed to create new routes.', 'rest-routes')
        );
    }

    public function createItem($request)
    {
        if (! empty($request['id'])) {
            return new \WP_Error(
                'rest_route_exists',
                __('Cannot create existing route.', 'rest-routes'),
                array('status' => 400)
            );
        }

        $settings = $request->get_param('settings');
        if (! is_array($settings)) {
            wp_send_json_error(
                array(
                    'message' => __('Invalid settings', 'rest-routes'),
                )
            );
        }

        $validated = $this->validator->validate($settings);
        if (is_wp_error($validated)) {
            wp_send_json_error(
                array(
                    'message' => $validated->get_error_message(),
                    'errors'  => $validated->get_error_data()['errors'] ?? [],
                )
            );
        }

        $routeIdParam = $request->get_param('routeId');
        if ($routeIdParam) {
            $result = $this->repository->update(
                (int) $routeIdParam,
                $validated,
                ['source' => 'admin_ui']
            );
        } else {
            $result = $this->repository->create($validated, ['source' => 'admin_ui']);
        }

        if (is_wp_error($result)) {
            wp_send_json_error(
                array(
                    'message' => $result->get_error_message(),
                    'errors'  => $result->get_error_data()['errors'] ?? [],
                )
            );
        }

        wp_send_json_success(array('route_id' => $result['id']));
    }
}
