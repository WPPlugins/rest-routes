<?php

declare(strict_types=1);

namespace RestRoutes\Authoring;

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Ring-buffer audit log for AI applies and agent authoring writes.
 */
class AuditLog
{
    public const OPTION_KEY = 'rest_routes_authoring_audit_log';
    public const MAX_ENTRIES = 200;

    /**
     * @param array<string, mixed> $context
     */
    public function record(string $event, array $context = []): void
    {
        $entry = [
            'id'        => uniqid('rr_', true),
            'event'     => sanitize_key($event),
            'user_id'   => get_current_user_id(),
            'timestamp' => time(),
            'context'   => $this->sanitizeContext($context),
        ];

        $log = get_option(self::OPTION_KEY, []);
        if (! is_array($log)) {
            $log = [];
        }

        array_unshift($log, $entry);
        $log = array_slice($log, 0, self::MAX_ENTRIES);
        update_option(self::OPTION_KEY, $log, false);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function all(int $limit = 50): array
    {
        $log = get_option(self::OPTION_KEY, []);
        if (! is_array($log)) {
            return [];
        }

        return array_slice($log, 0, max(1, $limit));
    }

    /**
     * @param array<string, mixed> $context
     *
     * @return array<string, mixed>
     */
    private function sanitizeContext(array $context): array
    {
        $safe = [];
        foreach ($context as $key => $value) {
            $key = sanitize_key((string) $key);
            if (in_array($key, ['api_key', 'authorization', 'password', 'token'], true)) {
                continue;
            }
            if (is_scalar($value) || $value === null) {
                $safe[$key] = $value;
            } elseif (is_array($value)) {
                $safe[$key] = array_map(
                    static function ($item) {
                        return is_scalar($item) || $item === null ? $item : null;
                    },
                    $value
                );
            }
        }

        return $safe;
    }
}
