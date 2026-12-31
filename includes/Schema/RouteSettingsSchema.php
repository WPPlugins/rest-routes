<?php

declare(strict_types=1);

namespace RestRoutes\Schema;

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Published route-settings contract (version + action maps + file path).
 */
class RouteSettingsSchema
{
    public const CURRENT_VERSION = 1;

    public const ACTION_KEYS = [
        'display_data'         => 'displayData',
        'create_post'          => 'createPosts',
        'edit_post'            => 'editPost',
        'display_taxonomies'   => 'displayTaxonomies',
        'create_taxonomies'    => 'createTaxonomies',
        'edit_taxonomies'      => 'editTaxonomies',
        'display_users'        => 'displayUsers',
        'create_users'         => 'createUsers',
        'edit_users'           => 'editUsers',
        'display_custom_table' => 'displayCustomTable',
        'create_custom_table'  => 'createCustomTable',
        'edit_custom_table'    => 'editCustomTable',
        'delete_custom_table'  => 'deleteCustomTable',
        'rest_api_call'        => 'restApiCall',
        'custom_sql_query'     => 'customSQLQuery',
    ];

    /** Actions AI generation may never emit. */
    public const AI_BANNED_ACTIONS = [
        'custom_sql_query',
    ];

    public const METHODS = [
        'GET',
        'POST',
        'PUT',
        'PATCH',
        'DELETE',
        'PUT, PATCH',
    ];

    public const MUTATING_METHODS = [
        'POST',
        'PUT',
        'PATCH',
        'DELETE',
        'PUT, PATCH',
    ];

    public const DEFAULT_AI_MUTATING_CAPABILITY = 'edit_posts';

    public static function filePath(): string
    {
        return REST_ROUTES_PLUGIN_PATH . '/schemas/rest-route-settings.schema.json';
    }

    /**
     * @return array<string, mixed>
     */
    public static function load(): array
    {
        $path = self::filePath();
        if (! is_readable($path)) {
            return [];
        }

        $raw = file_get_contents($path);
        if ($raw === false || $raw === '') {
            return [];
        }

        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @return list<string>
     */
    public static function allowedActions(): array
    {
        return array_keys(self::ACTION_KEYS);
    }

    public static function actionSettingsKey(string $action): ?string
    {
        return self::ACTION_KEYS[$action] ?? null;
    }
}
