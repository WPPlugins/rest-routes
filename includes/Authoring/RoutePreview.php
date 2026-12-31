<?php

declare(strict_types=1);

namespace RestRoutes\Authoring;

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Human-readable preview / diff for route settings before apply.
 */
class RoutePreview
{
    /**
     * @param array<string, mixed>|null $current
     * @param array<string, mixed>      $proposed
     *
     * @return array<string, mixed>
     */
    public function build(?array $current, array $proposed): array
    {
        $summary = [];
        foreach ($proposed['endpoints'] ?? [] as $endpoint) {
            if (! is_array($endpoint)) {
                continue;
            }
            $params = [];
            foreach ($endpoint['parameters'] ?? [] as $parameter) {
                if (is_array($parameter) && isset($parameter['name'])) {
                    $params[] = sprintf(
                        '%s (%s)',
                        $parameter['name'],
                        $parameter['type'] ?? 'any'
                    );
                }
            }
            $summary[] = [
                'method'     => $endpoint['method'] ?? '',
                'action'     => $endpoint['action'] ?? '',
                'capability' => $endpoint['capability'] ?? '',
                'parameters'  => $params,
                'enabled'    => (bool) ($endpoint['enabled'] ?? true),
            ];
        }

        $warnings = $this->collectWarnings($proposed);

        return [
            'path' => sprintf(
                '%s/%s',
                $proposed['namespace'] ?? '',
                $proposed['routeName'] ?? ''
            ),
            'enabled'  => (bool) ($proposed['enabled'] ?? false),
            'summary'  => $summary,
            'warnings' => $warnings,
            'diff'     => [
                'before' => $current,
                'after'  => $proposed,
                'changed' => $current === null
                    || wp_json_encode($current) !== wp_json_encode($proposed),
            ],
        ];
    }

    /**
     * @param array<string, mixed> $settings
     *
     * @return list<string>
     */
    private function collectWarnings(array $settings): array
    {
        $warnings = [];
        foreach ($settings['endpoints'] ?? [] as $index => $endpoint) {
            if (! is_array($endpoint)) {
                continue;
            }
            $method = (string) ($endpoint['method'] ?? 'GET');
            $cap    = (string) ($endpoint['capability'] ?? '');
            if ($method !== 'GET' && $cap === 'all') {
                $warnings[] = sprintf(
                    'Endpoint %d uses a mutating method (%s) with public capability "all".',
                    (int) $index,
                    $method
                );
            }
            if (($endpoint['action'] ?? '') === 'custom_sql_query') {
                $warnings[] = sprintf(
                    'Endpoint %d uses custom_sql_query — not allowed for AI generation.',
                    (int) $index
                );
            }
        }

        return $warnings;
    }
}
