<?php

declare(strict_types=1);

namespace RestRoutes\Capabilities;

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Dedicated capability for route authoring, AI builder, and agent APIs.
 */
class ManageRoutes
{
    public const CAPABILITY = 'rest_routes_manage_routes';

    /**
     * Grant the capability to administrators (and keep it on role updates).
     */
    public static function register(): void
    {
        add_action('init', [self::class, 'ensureAdministratorHasCapability'], 5);
    }

    public static function ensureAdministratorHasCapability(): void
    {
        $role = get_role('administrator');
        if (! $role instanceof \WP_Role) {
            return;
        }

        if (! $role->has_cap(self::CAPABILITY)) {
            $role->add_cap(self::CAPABILITY);
        }
    }

    public static function currentUserCan(): bool
    {
        return current_user_can(self::CAPABILITY);
    }

    /**
     * @return true|\WP_Error
     */
    public static function permissionOrError(string $errorCode, string $message)
    {
        if (self::currentUserCan()) {
            return true;
        }

        return new \WP_Error(
            $errorCode,
            $message,
            ['status' => rest_authorization_required_code()]
        );
    }
}
