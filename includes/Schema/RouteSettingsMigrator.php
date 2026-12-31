<?php

declare(strict_types=1);

namespace RestRoutes\Schema;

if (! defined('ABSPATH')) {
    exit;
}

use RestRoutes\Hooks\REST\CustomRoutes;

/**
 * Adds schemaVersion to legacy rest_route_settings without changing runtime shape.
 */
class RouteSettingsMigrator
{
    public const OPTION_FLAG = 'rest_routes_schema_migrated_v1';

    public function registerHooks(): void
    {
        add_action('admin_init', [$this, 'maybeMigrateAll'], 20);
        add_action('rest_api_init', [$this, 'maybeMigrateAll'], 5);
    }

    public function maybeMigrateAll(): void
    {
        if (get_option(self::OPTION_FLAG)) {
            return;
        }

        $this->migrateAll();
        update_option(self::OPTION_FLAG, 1, false);
    }

    public function migrateAll(): int
    {
        $posts = get_posts(
            [
                'post_type'      => CustomRoutes::ROUTE_CPT,
                'post_status'    => 'any',
                'posts_per_page' => -1,
                'fields'         => 'ids',
            ]
        );

        $count = 0;
        foreach ($posts as $postId) {
            if ($this->migrateOne((int) $postId)) {
                ++$count;
            }
        }

        return $count;
    }

    public function migrateOne(int $postId): bool
    {
        $settings = get_post_meta($postId, CustomRoutes::ROUTE_SETTINGS, true);
        if (! is_array($settings) || $settings === []) {
            return false;
        }

        if (
            isset($settings['schemaVersion'])
            && (int) $settings['schemaVersion'] === RouteSettingsSchema::CURRENT_VERSION
        ) {
            return false;
        }

        $settings['schemaVersion'] = RouteSettingsSchema::CURRENT_VERSION;
        update_post_meta($postId, CustomRoutes::ROUTE_SETTINGS, $settings);

        return true;
    }
}
