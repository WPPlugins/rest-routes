<?php

declare(strict_types=1);

namespace RestRoutes\Hooks\CLI;

if (! defined('ABSPATH')) {
    exit;
}

use RestRoutes\Authoring\RouteRepository;
use RestRoutes\Capabilities\ManageRoutes;
use RestRoutes\Hooks\IHook;
use RestRoutes\Schema\RouteSettingsSchema;
use RestRoutes\Schema\RouteSettingsValidator;

/**
 * WP-CLI: wp rest-routes …
 */
class Commands implements IHook
{
    public function registerHooks()
    {
        self::bootstrap();
    }

    public static function bootstrap(): void
    {
        if (! defined('WP_CLI') || ! constant('WP_CLI')) {
            return;
        }

        if (! class_exists('WP_CLI')) {
            return;
        }

        \WP_CLI::add_command('rest-routes list', [self::class, 'listRoutes']);
        \WP_CLI::add_command('rest-routes get', [self::class, 'getRoute']);
        \WP_CLI::add_command('rest-routes validate', [self::class, 'validate']);
        \WP_CLI::add_command('rest-routes schema', [self::class, 'schema']);
        \WP_CLI::add_command('rest-routes create', [self::class, 'create']);
        \WP_CLI::add_command('rest-routes update', [self::class, 'update']);
    }

    /**
     * List routes.
     *
     * ## EXAMPLES
     *
     *     wp rest-routes list
     *
     * @when after_wp_load
     */
    public static function listRoutes(): void
    {
        self::assertCapability();
        self::assertPro('list');
        $rows = (new RouteRepository())->listRoutes();
        \WP_CLI\Utils\format_items('table', $rows, ['id', 'namespace', 'routeName', 'enabled', 'updated']);
    }

    /**
     * Get a route by ID.
     *
     * ## OPTIONS
     *
     * <id>
     * : Route post ID.
     *
     * @when after_wp_load
     *
     * @param array<int, string> $args
     */
    public static function getRoute(array $args): void
    {
        self::assertCapability();
        self::assertPro('get');
        $result = (new RouteRepository())->getRoute((int) $args[0]);
        if (is_wp_error($result)) {
            \WP_CLI::error($result->get_error_message());
        }
        \WP_CLI::print_value($result, ['format' => 'json']);
    }

    /**
     * Validate settings JSON from a file.
     *
     * ## OPTIONS
     *
     * --file=<path>
     * : Path to JSON file.
     *
     * [--from-ai]
     * : Apply AI generation rules (ban custom SQL, tighten caps).
     *
     * @when after_wp_load
     *
     * @param array<int, string>   $args
     * @param array<string, mixed> $assoc
     */
    public static function validate(array $args, array $assoc): void
    {
        self::assertCapability();
        $settings = self::readFileSettings($assoc);
        $result   = (new RouteSettingsValidator())->validate(
            $settings,
            ['from_ai' => ! empty($assoc['from-ai'])]
        );
        if (is_wp_error($result)) {
            $errors = $result->get_error_data()['errors'] ?? [$result->get_error_message()];
            \WP_CLI::error(implode("\n", $errors));
        }
        \WP_CLI::success(__('Valid.', 'rest-routes'));
        \WP_CLI::print_value($result, ['format' => 'json']);
    }

    /**
     * Print the JSON Schema.
     *
     * @when after_wp_load
     */
    public static function schema(): void
    {
        self::assertCapability();
        \WP_CLI::print_value(
            [
                'schemaVersion' => RouteSettingsSchema::CURRENT_VERSION,
                'schema'        => RouteSettingsSchema::load(),
            ],
            ['format' => 'json']
        );
    }

    /**
     * Create a route from a JSON file (Pro).
     *
     * ## OPTIONS
     *
     * --file=<path>
     * : Path to JSON file containing settings (or { "settings": … }).
     *
     * @when after_wp_load
     *
     * @param array<int, string>   $args
     * @param array<string, mixed> $assoc
     */
    public static function create(array $args, array $assoc): void
    {
        self::assertCapability();
        self::assertPro('create');
        $settings = self::readFileSettings($assoc);
        $result   = (new RouteRepository())->create($settings, ['source' => 'cli']);
        if (is_wp_error($result)) {
            \WP_CLI::error($result->get_error_message());
        }
        \WP_CLI::success(
            sprintf(
                /* translators: %d: route post ID */
                __('Created route %d.', 'rest-routes'),
                $result['id']
            )
        );
        \WP_CLI::print_value($result, ['format' => 'json']);
    }

    /**
     * Update a route from a JSON file (Pro).
     *
     * ## OPTIONS
     *
     * <id>
     * : Route post ID.
     *
     * --file=<path>
     * : Path to JSON file.
     *
     * @when after_wp_load
     *
     * @param array<int, string>   $args
     * @param array<string, mixed> $assoc
     */
    public static function update(array $args, array $assoc): void
    {
        self::assertCapability();
        self::assertPro('update');
        $settings = self::readFileSettings($assoc);
        $result   = (new RouteRepository())->update((int) $args[0], $settings, ['source' => 'cli']);
        if (is_wp_error($result)) {
            \WP_CLI::error($result->get_error_message());
        }
        \WP_CLI::success(
            sprintf(
                /* translators: %d: route post ID */
                __('Updated route %d.', 'rest-routes'),
                $result['id']
            )
        );
        \WP_CLI::print_value($result, ['format' => 'json']);
    }

    private static function assertCapability(): void
    {
        if (! ManageRoutes::currentUserCan() && ! current_user_can('manage_options')) {
            // WP-CLI often runs as --user=1; still enforce the dedicated cap when possible.
            if (! is_user_logged_in()) {
                return;
            }
            \WP_CLI::error(
                __('Missing capability rest_routes_manage_routes.', 'rest-routes')
            );
        }
    }

    private static function assertPro(string $command): void
    {
        if (in_array($command, ['validate', 'schema'], true)) {
            return;
        }

        $ok = false;
        if (function_exists('rest_routes_fs')) {
            /** @phpstan-ignore-next-line */
            $ok = rest_routes_fs()->is__premium_only() || rest_routes_fs()->can_use_premium_code();
        }

        if ($ok) {
            return;
        }

        \WP_CLI::error(
            __('This command requires Rest Routes Pro.', 'rest-routes')
        );
    }

    /**
     * @param array<string, mixed> $assoc
     *
     * @return array<string, mixed>
     */
    private static function readFileSettings(array $assoc): array
    {
        if (empty($assoc['file']) || ! is_string($assoc['file'])) {
            \WP_CLI::error(
                __('Pass --file=path/to/route.json', 'rest-routes')
            );
        }

        $path = $assoc['file'];
        if (! is_readable($path)) {
            \WP_CLI::error(
                sprintf(
                    /* translators: %s: file path */
                    __('File is not readable: %s', 'rest-routes'),
                    $path
                )
            );
        }

        $raw = file_get_contents($path);
        $decoded = json_decode((string) $raw, true);
        if (! is_array($decoded)) {
            \WP_CLI::error(__('Invalid JSON in file.', 'rest-routes'));
        }

        if (isset($decoded['settings']) && is_array($decoded['settings'])) {
            return $decoded['settings'];
        }

        return $decoded;
    }
}
