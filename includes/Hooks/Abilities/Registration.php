<?php

declare(strict_types=1);

namespace RestRoutes\Hooks\Abilities;

if (! defined('ABSPATH')) {
    exit;
}

use RestRoutes\Authoring\RouteRepository;
use RestRoutes\Authoring\SiteContext;
use RestRoutes\Capabilities\ManageRoutes;
use RestRoutes\Hooks\IHook;
use RestRoutes\Schema\RouteSettingsSchema;
use RestRoutes\Schema\RouteSettingsValidator;

/**
 * WordPress 6.9+ Abilities API registration for MCP Adapter consumers.
 */
class Registration implements IHook
{
    public function registerHooks()
    {
        if (! function_exists('wp_register_ability')) {
            return;
        }

        add_action('wp_abilities_api_categories_init', [$this, 'registerCategory']);
        add_action('wp_abilities_api_init', [$this, 'registerAbilities']);
    }

    public function registerCategory(): void
    {
        if (! function_exists('wp_register_ability_category')) {
            return;
        }

        wp_register_ability_category(
            'rest-routes',
            [
                'label'       => __('Rest Routes', 'rest-routes'),
                'description' => __('Author and validate custom REST API routes.', 'rest-routes'),
            ]
        );
    }

    public function registerAbilities(): void
    {
        $this->registerReadAbilities();

        
    }

    private function registerReadAbilities(): void
    {
        wp_register_ability(
            'rest-routes/get-schema',
            [
                'label'       => __('Get Rest Routes schema', 'rest-routes'),
                'description' => __('Returns the JSON Schema for rest_route_settings.', 'rest-routes'),
                'category'    => 'rest-routes',
                'input_schema' => [
                    'type'                 => 'object',
                    'additionalProperties' => false,
                    'properties'           => new \stdClass(),
                ],
                'output_schema' => [
                    'type' => 'object',
                ],
                'execute_callback' => static function () {
                    return [
                        'schemaVersion' => RouteSettingsSchema::CURRENT_VERSION,
                        'schema'        => RouteSettingsSchema::load(),
                        'actionKeys'    => RouteSettingsSchema::ACTION_KEYS,
                        'aiBannedActions' => RouteSettingsSchema::AI_BANNED_ACTIONS,
                    ];
                },
                'permission_callback' => [$this, 'canManage'],
                'meta' => [
                    'mcp' => ['public' => true],
                    'annotations' => ['readonly' => true],
                ],
            ]
        );

        wp_register_ability(
            'rest-routes/validate-route-config',
            [
                'label'       => __('Validate Rest Routes config', 'rest-routes'),
                'description' => __('Dry-run validation of a rest_route_settings object.', 'rest-routes'),
                'category'    => 'rest-routes',
                'input_schema' => [
                    'type'       => 'object',
                    'required'   => ['settings'],
                    'properties' => [
                        'settings' => ['type' => 'object'],
                        'from_ai'  => ['type' => 'boolean'],
                    ],
                ],
                'output_schema' => ['type' => 'object'],
                'execute_callback' => static function (array $input) {
                    $validator = new RouteSettingsValidator();
                    $result = $validator->validate(
                        $input['settings'] ?? null,
                        ['from_ai' => ! empty($input['from_ai'])]
                    );
                    if (is_wp_error($result)) {
                        return [
                            'valid'  => false,
                            'errors' => $result->get_error_data()['errors'] ?? [$result->get_error_message()],
                        ];
                    }

                    return ['valid' => true, 'settings' => $result];
                },
                'permission_callback' => [$this, 'canManage'],
                'meta' => [
                    'mcp' => ['public' => true],
                    'annotations' => ['readonly' => true],
                ],
            ]
        );
    }

    private function registerWriteAbilities(): void
    {
        $repository = new RouteRepository();

        wp_register_ability(
            'rest-routes/list-routes',
            [
                'label'       => __('List Rest Routes', 'rest-routes'),
                'description' => __('List custom routes (id, namespace, routeName, enabled).', 'rest-routes'),
                'category'    => 'rest-routes',
                'input_schema' => [
                    'type'                 => 'object',
                    'additionalProperties' => false,
                    'properties'           => new \stdClass(),
                ],
                'output_schema' => ['type' => 'object'],
                'execute_callback' => static function () use ($repository) {
                    return ['routes' => $repository->listRoutes()];
                },
                'permission_callback' => [$this, 'canManage'],
                'meta' => [
                    'mcp' => ['public' => true],
                    'annotations' => ['readonly' => true],
                ],
            ]
        );

        wp_register_ability(
            'rest-routes/get-route',
            [
                'label'       => __('Get Rest Route', 'rest-routes'),
                'description' => __('Fetch full settings for a route by ID.', 'rest-routes'),
                'category'    => 'rest-routes',
                'input_schema' => [
                    'type'       => 'object',
                    'required'   => ['id'],
                    'properties' => [
                        'id' => ['type' => 'integer'],
                    ],
                ],
                'output_schema' => ['type' => 'object'],
                'execute_callback' => static function (array $input) use ($repository) {
                    $result = $repository->getRoute((int) ($input['id'] ?? 0));
                    if (is_wp_error($result)) {
                        return ['error' => $result->get_error_message()];
                    }

                    return $result;
                },
                'permission_callback' => [$this, 'canManage'],
                'meta' => [
                    'mcp' => ['public' => true],
                    'annotations' => ['readonly' => true],
                ],
            ]
        );

        wp_register_ability(
            'rest-routes/get-site-context',
            [
                'label'       => __('Get Rest Routes site context', 'rest-routes'),
                'description' => __('Post types, taxonomies, and hints for route generation.', 'rest-routes'),
                'category'    => 'rest-routes',
                'input_schema' => [
                    'type'                 => 'object',
                    'additionalProperties' => false,
                    'properties'           => new \stdClass(),
                ],
                'output_schema' => ['type' => 'object'],
                'execute_callback' => static function () {
                    return (new SiteContext())->get();
                },
                'permission_callback' => [$this, 'canManage'],
                'meta' => [
                    'mcp' => ['public' => true],
                    'annotations' => ['readonly' => true],
                ],
            ]
        );

        wp_register_ability(
            'rest-routes/create-route',
            [
                'label'       => __('Create Rest Route', 'rest-routes'),
                'description' => __('Create a validated custom route from rest_route_settings JSON.', 'rest-routes'),
                'category'    => 'rest-routes',
                'input_schema' => [
                    'type'       => 'object',
                    'required'   => ['settings'],
                    'properties' => [
                        'settings' => ['type' => 'object'],
                    ],
                ],
                'output_schema' => ['type' => 'object'],
                'execute_callback' => static function (array $input) use ($repository) {
                    $result = $repository->create(
                        is_array($input['settings'] ?? null) ? $input['settings'] : [],
                        ['source' => 'ability']
                    );
                    if (is_wp_error($result)) {
                        return [
                            'error'  => $result->get_error_message(),
                            'errors' => $result->get_error_data()['errors'] ?? [],
                        ];
                    }

                    return $result;
                },
                'permission_callback' => [$this, 'canManage'],
                'meta' => [
                    'mcp' => ['public' => true],
                ],
            ]
        );

        wp_register_ability(
            'rest-routes/update-route',
            [
                'label'       => __('Update Rest Route', 'rest-routes'),
                'description' => __('Update a route with validated rest_route_settings JSON.', 'rest-routes'),
                'category'    => 'rest-routes',
                'input_schema' => [
                    'type'       => 'object',
                    'required'   => ['id', 'settings'],
                    'properties' => [
                        'id'       => ['type' => 'integer'],
                        'settings' => ['type' => 'object'],
                    ],
                ],
                'output_schema' => ['type' => 'object'],
                'execute_callback' => static function (array $input) use ($repository) {
                    $result = $repository->update(
                        (int) ($input['id'] ?? 0),
                        is_array($input['settings'] ?? null) ? $input['settings'] : [],
                        ['source' => 'ability']
                    );
                    if (is_wp_error($result)) {
                        return [
                            'error'  => $result->get_error_message(),
                            'errors' => $result->get_error_data()['errors'] ?? [],
                        ];
                    }

                    return $result;
                },
                'permission_callback' => [$this, 'canManage'],
                'meta' => [
                    'mcp' => ['public' => true],
                ],
            ]
        );
    }

    /**
     * @return bool|\WP_Error
     */
    public function canManage()
    {
        return ManageRoutes::currentUserCan();
    }
}
