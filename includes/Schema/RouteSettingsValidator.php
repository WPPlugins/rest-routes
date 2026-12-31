<?php

declare(strict_types=1);

namespace RestRoutes\Schema;

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Server-side validation + normalization for rest_route_settings.
 */
class RouteSettingsValidator
{
    /**
     * Validate settings. Returns normalized settings or WP_Error.
     *
     * @param mixed                $settings
     * @param array<string, mixed> $options {
     *     @type bool $from_ai Reject AI-banned actions (custom SQL).
     *     @type bool $strict_skeleton Require known action payload keys when present.
     * }
     *
     * @return array<string, mixed>|\WP_Error
     */
    public function validate($settings, array $options = [])
    {
        $fromAi = ! empty($options['from_ai']);
        $errors = [];

        if (! is_array($settings)) {
            return new \WP_Error(
                'rest_routes_invalid_settings',
                __('Route settings must be an object.', 'rest-routes'),
                ['status' => 400]
            );
        }

        if (isset($settings['schemaVersion'])) {
            if (
                ! is_int($settings['schemaVersion'])
                && ! (is_string($settings['schemaVersion']) && ctype_digit($settings['schemaVersion']))
            ) {
                $errors[] = 'schemaVersion must be an integer.';
            } else {
                $version = (int) $settings['schemaVersion'];
                if ($version !== RouteSettingsSchema::CURRENT_VERSION) {
                    $errors[] = sprintf(
                        'Unsupported schemaVersion %d; expected %d.',
                        $version,
                        RouteSettingsSchema::CURRENT_VERSION
                    );
                }
            }
        }

        foreach (['namespace', 'routeName'] as $field) {
            if (! isset($settings[$field]) || ! is_string($settings[$field]) || $settings[$field] === '') {
                $errors[] = sprintf('%s is required and must be a non-empty string.', $field);
            } elseif (
                ! preg_match(
                    '/^[A-Za-z0-9][A-Za-z0-9_\-]*(\/[A-Za-z0-9][A-Za-z0-9_\-]*)*$/',
                    $settings[$field]
                )
            ) {
                $errors[] = sprintf('%s contains invalid characters.', $field);
            }
        }

        if (! array_key_exists('enabled', $settings) || ! is_bool($settings['enabled'])) {
            $errors[] = 'enabled must be a boolean.';
        }

        if (! isset($settings['endpoints']) || ! is_array($settings['endpoints']) || $settings['endpoints'] === []) {
            $errors[] = 'endpoints must be a non-empty array.';
        } else {
            foreach ($settings['endpoints'] as $index => $endpoint) {
                $errors = array_merge(
                    $errors,
                    $this->validateEndpoint($endpoint, (int) $index, $fromAi)
                );
            }
        }

        // Reject executable PHP / raw SQL top-level smuggling.
        foreach (array_keys($settings) as $key) {
            if (
                ! in_array(
                    $key,
                    ['schemaVersion', 'namespace', 'routeName', 'enabled', 'endpoints'],
                    true
                )
            ) {
                $errors[] = sprintf('Unknown top-level key "%s".', $key);
            }
        }

        if ($errors !== []) {
            return new \WP_Error(
                'rest_routes_schema_invalid',
                __('Route settings failed schema validation.', 'rest-routes'),
                [
                    'status' => 400,
                    'errors' => $errors,
                ]
            );
        }

        return $this->normalize($settings, $fromAi);
    }

    /**
     * @param mixed $endpoint
     *
     * @return list<string>
     */
    private function validateEndpoint($endpoint, int $index, bool $fromAi): array
    {
        $errors = [];
        $prefix = sprintf('endpoints[%d]', $index);

        if (! is_array($endpoint)) {
            return [$prefix . ' must be an object.'];
        }

        if (! isset($endpoint['method']) || ! is_string($endpoint['method'])) {
            $errors[] = $prefix . '.method is required.';
        } elseif (! in_array($endpoint['method'], RouteSettingsSchema::METHODS, true)) {
            $errors[] = $prefix . '.method is not an allowed HTTP method.';
        }

        if (! isset($endpoint['action']) || ! is_string($endpoint['action'])) {
            $errors[] = $prefix . '.action is required.';
        } elseif (! in_array($endpoint['action'], RouteSettingsSchema::allowedActions(), true)) {
            $errors[] = $prefix . '.action is not a known action.';
        } elseif (
            $fromAi
            && in_array($endpoint['action'], RouteSettingsSchema::AI_BANNED_ACTIONS, true)
        ) {
            $errors[] = $prefix . '.action custom_sql_query is not allowed for AI-generated routes.';
        }

        if (
            ! isset($endpoint['capability'])
            || ! is_string($endpoint['capability'])
            || $endpoint['capability'] === ''
        ) {
            $errors[] = $prefix . '.capability is required.';
        }

        if (! array_key_exists('enabled', $endpoint) || ! is_bool($endpoint['enabled'])) {
            $errors[] = $prefix . '.enabled must be a boolean.';
        }

        if (! isset($endpoint['parameters']) || ! is_array($endpoint['parameters'])) {
            $errors[] = $prefix . '.parameters must be an array.';
        } else {
            foreach ($endpoint['parameters'] as $pIndex => $parameter) {
                if (! is_array($parameter)) {
                    $errors[] = sprintf('%s.parameters[%d] must be an object.', $prefix, $pIndex);
                    continue;
                }
                if (empty($parameter['name']) || ! is_string($parameter['name'])) {
                    $errors[] = sprintf('%s.parameters[%d].name is required.', $prefix, $pIndex);
                }
                if (empty($parameter['type']) || ! is_string($parameter['type'])) {
                    $errors[] = sprintf('%s.parameters[%d].type is required.', $prefix, $pIndex);
                } elseif (! in_array($parameter['type'], ['any', 'number', 'boolean', 'string'], true)) {
                    $errors[] = sprintf('%s.parameters[%d].type is invalid.', $prefix, $pIndex);
                }
            }
        }

        // Never accept PHP payloads from models or clients.
        foreach ($endpoint as $key => $value) {
            if (is_string($value) && preg_match('/<\?php|eval\s*\(|assert\s*\(/i', $value)) {
                $errors[] = sprintf('%s.%s appears to contain executable PHP and was rejected.', $prefix, $key);
            }
        }

        return $errors;
    }

    /**
     * @param array<string, mixed> $settings
     *
     * @return array<string, mixed>
     */
    public function normalize(array $settings, bool $fromAi = false): array
    {
        $settings['schemaVersion'] = RouteSettingsSchema::CURRENT_VERSION;
        $settings['namespace']     = (string) $settings['namespace'];
        $settings['routeName']     = (string) $settings['routeName'];
        $settings['enabled']       = (bool) $settings['enabled'];

        foreach ($settings['endpoints'] as $i => $endpoint) {
            if (! is_array($endpoint)) {
                continue;
            }

            $action = (string) ($endpoint['action'] ?? 'display_data');
            $method = (string) ($endpoint['method'] ?? 'GET');

            if (
                $fromAi
                && in_array($method, RouteSettingsSchema::MUTATING_METHODS, true)
                && (
                    ! isset($endpoint['capability'])
                    || $endpoint['capability'] === 'all'
                    || $endpoint['capability'] === ''
                )
            ) {
                $endpoint['capability'] = RouteSettingsSchema::DEFAULT_AI_MUTATING_CAPABILITY;
            }

            $endpoint['method']     = $method;
            $endpoint['action']     = $action;
            $endpoint['capability'] = (string) ($endpoint['capability'] ?? 'manage_options');
            $endpoint['enabled']    = (bool) ($endpoint['enabled'] ?? true);
            $endpoint['parameters']  = isset($endpoint['parameters']) && is_array($endpoint['parameters'])
                ? array_values($endpoint['parameters'])
                : [];

            foreach ($endpoint['parameters'] as $pIndex => $parameter) {
                if (! is_array($parameter)) {
                    unset($endpoint['parameters'][$pIndex]);
                    continue;
                }
                $endpoint['parameters'][$pIndex]['required'] = ! empty($parameter['required']);
                if (! array_key_exists('default', $parameter)) {
                    $endpoint['parameters'][$pIndex]['default'] = '';
                }
            }
            $endpoint['parameters'] = array_values($endpoint['parameters']);

            // Ensure the active action payload key exists so the visual editor round-trips.
            $payloadKey = RouteSettingsSchema::actionSettingsKey($action);
            if ($payloadKey !== null && ! isset($endpoint[$payloadKey])) {
                $endpoint[$payloadKey] = [];
            }

            // UI section flags expected by the React editor.
            foreach (
                [
                    'actionSection'     => false,
                    'parametersSection' => false,
                    'methodSection'     => true,
                    'privacySection'    => false,
                    'actionBodySection' => false,
                ] as $flag => $default
            ) {
                if (! array_key_exists($flag, $endpoint)) {
                    $endpoint[$flag] = $default;
                }
            }

            if (! isset($endpoint['opacity'])) {
                $endpoint['opacity'] = 1;
            }

            $settings['endpoints'][$i] = $endpoint;
        }

        $settings['endpoints'] = array_values($settings['endpoints']);

        return $settings;
    }
}
