<?php

declare(strict_types=1);

namespace RestRoutes\Helpers;

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Validates and quotes SQL identifiers (table / column names).
 *
 * Identifiers cannot be bound with $wpdb->prepare(); they must be allowlisted
 * or matched against a strict pattern before interpolation.
 */
class SqlIdentifier
{
    /**
     * Unquoted MySQL identifier: letters, digits, underscore only.
     * Rejects backticks, spaces, dots, and SQL metacharacters.
     */
    public static function isValid($identifier): bool
    {
        if (! is_string($identifier) || $identifier === '') {
            return false;
        }

        return (bool) preg_match('/^[A-Za-z0-9_]+$/', $identifier);
    }

    /**
     * Quote a validated identifier with backticks.
     *
     * @throws \InvalidArgumentException When the identifier is not valid.
     */
    public static function quote($identifier): string
    {
        if (! self::isValid($identifier)) {
            throw new \InvalidArgumentException('Invalid SQL identifier.');
        }

        return '`' . $identifier . '`';
    }

    /**
     * Whether ORDER BY direction is ASC or DESC (case-insensitive).
     */
    public static function isValidOrderDirection($direction): bool
    {
        if (! is_string($direction) || $direction === '') {
            return false;
        }

        return in_array(strtoupper($direction), ['ASC', 'DESC'], true);
    }
}
