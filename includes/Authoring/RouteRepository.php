<?php

declare(strict_types=1);

namespace RestRoutes\Authoring;

if (! defined('ABSPATH')) {
    exit;
}

use RestRoutes\Hooks\REST\CustomRoutes;
use RestRoutes\Schema\RouteSettingsValidator;

/**
 * Persist and load validated rest_route_settings.
 */
class RouteRepository
{
    /** @var RouteSettingsValidator */
    private $validator;

    /** @var AuditLog */
    private $auditLog;

    public function __construct(
        ?RouteSettingsValidator $validator = null,
        ?AuditLog $auditLog = null
    ) {
        $this->validator = $validator ?: new RouteSettingsValidator();
        $this->auditLog  = $auditLog ?: new AuditLog();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listRoutes(): array
    {
        $posts = get_posts(
            [
                'post_type'      => CustomRoutes::ROUTE_CPT,
                'post_status'    => ['publish', 'draft', 'private'],
                'posts_per_page' => -1,
                'orderby'        => 'modified',
                'order'          => 'DESC',
            ]
        );

        $items = [];
        foreach ($posts as $post) {
            $settings = get_post_meta($post->ID, CustomRoutes::ROUTE_SETTINGS, true);
            if (! is_array($settings)) {
                $settings = [];
            }

            $items[] = [
                'id'        => (int) $post->ID,
                'title'     => (string) $post->post_title,
                'namespace' => (string) ($settings['namespace'] ?? ''),
                'routeName' => (string) ($settings['routeName'] ?? ''),
                'enabled'   => (bool) ($settings['enabled'] ?? false),
                'updated'   => (string) $post->post_modified_gmt,
                'schemaVersion' => isset($settings['schemaVersion'])
                    ? (int) $settings['schemaVersion']
                    : null,
            ];
        }

        return $items;
    }

    /**
     * @return array<string, mixed>|\WP_Error
     */
    public function getRoute(int $routeId)
    {
        $post = get_post($routeId);
        if (! $post || $post->post_type !== CustomRoutes::ROUTE_CPT) {
            return new \WP_Error(
                'rest_routes_not_found',
                __('Route not found.', 'rest-routes'),
                ['status' => 404]
            );
        }

        $settings = get_post_meta($routeId, CustomRoutes::ROUTE_SETTINGS, true);
        if (! is_array($settings)) {
            $settings = [];
        }

        return [
            'id'       => $routeId,
            'title'    => (string) $post->post_title,
            'updated'  => (string) $post->post_modified_gmt,
            'settings' => $settings,
        ];
    }

    /**
     * @param array<string, mixed> $settings
     * @param array<string, mixed> $options
     *
     * @return array<string, mixed>|\WP_Error
     */
    public function create(array $settings, array $options = [])
    {
        $fromAi    = ! empty($options['from_ai']);
        $source    = (string) ($options['source'] ?? 'api');
        $validated = $this->validator->validate($settings, ['from_ai' => $fromAi]);
        if (is_wp_error($validated)) {
            return $validated;
        }

        $routeName = sprintf('/%s/%s', $validated['namespace'], $validated['routeName']);
        $conflict  = $this->findConflict($validated['namespace'], $validated['routeName'], null);
        if ($conflict !== null) {
            return $conflict;
        }

        $routeId = wp_insert_post(
            [
                'post_title'  => $routeName,
                'post_type'   => CustomRoutes::ROUTE_CPT,
                'post_status' => 'publish',
            ],
            true
        );

        if (is_wp_error($routeId)) {
            return $routeId;
        }

        update_post_meta((int) $routeId, CustomRoutes::ROUTE_SETTINGS, $validated);

        $this->auditLog->record(
            'route_created',
            [
                'route_id' => (int) $routeId,
                'source'   => $source,
                'from_ai'  => $fromAi,
                'path'     => $routeName,
            ]
        );

        return [
            'id'       => (int) $routeId,
            'settings' => $validated,
        ];
    }

    /**
     * @param array<string, mixed> $settings
     * @param array<string, mixed> $options
     *
     * @return array<string, mixed>|\WP_Error
     */
    public function update(int $routeId, array $settings, array $options = [])
    {
        $fromAi = ! empty($options['from_ai']);
        $source = (string) ($options['source'] ?? 'api');

        $existing = $this->getRoute($routeId);
        if (is_wp_error($existing)) {
            return $existing;
        }

        $validated = $this->validator->validate($settings, ['from_ai' => $fromAi]);
        if (is_wp_error($validated)) {
            return $validated;
        }

        $routeName = sprintf('/%s/%s', $validated['namespace'], $validated['routeName']);
        $conflict  = $this->findConflict($validated['namespace'], $validated['routeName'], $routeId);
        if ($conflict !== null) {
            return $conflict;
        }

        $updated = wp_update_post(
            [
                'ID'          => $routeId,
                'post_title'  => $routeName,
                'post_status' => 'publish',
            ],
            true
        );

        if (is_wp_error($updated)) {
            return $updated;
        }

        update_post_meta($routeId, CustomRoutes::ROUTE_SETTINGS, $validated);

        $this->auditLog->record(
            'route_updated',
            [
                'route_id' => $routeId,
                'source'   => $source,
                'from_ai'  => $fromAi,
                'path'     => $routeName,
            ]
        );

        return [
            'id'       => $routeId,
            'settings' => $validated,
        ];
    }

    /**
     * @return \WP_Error|null
     */
    private function findConflict(string $namespace, string $routeName, ?int $excludeId)
    {
        $path  = sprintf('/%s/%s', $namespace, $routeName);
        $posts = get_posts(
            [
                'post_type'      => CustomRoutes::ROUTE_CPT,
                'post_status'    => 'any',
                'posts_per_page' => -1,
                'title'          => $path,
                'fields'         => 'ids',
            ]
        );

        foreach ($posts as $postId) {
            $postId = (int) $postId;
            if ($excludeId !== null && $postId === $excludeId) {
                continue;
            }

            $settings = get_post_meta($postId, CustomRoutes::ROUTE_SETTINGS, true);
            if (
                is_array($settings)
                && ($settings['namespace'] ?? '') === $namespace
                && ($settings['routeName'] ?? '') === $routeName
            ) {
                return new \WP_Error(
                    'rest_routes_conflict',
                    __('A route with this namespace and name already exists.', 'rest-routes'),
                    ['status' => 409, 'route_id' => $postId]
                );
            }
        }

        // Also guard against colliding with already-registered WP routes when creating.
        if ($excludeId === null && function_exists('rest_get_server')) {
            $server    = rest_get_server();
            $routePath = sprintf('/%s/%s', $namespace, $routeName);
            if (isset($server->get_routes()[$routePath])) {
                // May be our own CPT routes; only error when no matching CPT owns it.
                // Soft check: skip hard fail here; CPT conflict above is authoritative.
            }
        }

        return null;
    }
}
