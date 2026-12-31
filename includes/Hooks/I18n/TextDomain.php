<?php

declare(strict_types=1);

namespace RestRoutes\Hooks\I18n;

if (! defined('ABSPATH')) {
    exit;
}

use RestRoutes\Hooks\IHook;

/**
 * Register bundled translation lookup without load_plugin_textdomain().
 *
 * WordPress.org language packs under WP_LANG_DIR take precedence. When no
 * pack is installed, fall back to the plugin's languages/ folder (Pro zip
 * and free builds that ship MO files).
 *
 * Hooked on init for WP 6.7+ safe timing (no early translation loading).
 */
class TextDomain implements IHook
{
    public function registerHooks()
    {
        add_action('init', [$this, 'register'], 0);
    }

    public function register(): void
    {
        add_filter('load_textdomain_mofile', [$this, 'loadBundledMofile'], 10, 2);
    }

    /**
     * @param string $mofile Path WordPress intends to load.
     * @param string $domain Text domain.
     */
    public function loadBundledMofile(string $mofile, string $domain): string
    {
        if ('rest-routes' !== $domain) {
            return $mofile;
        }

        // Prefer an existing WP.org / WP_LANG_DIR translation pack.
        if (is_readable($mofile)) {
            return $mofile;
        }

        $locale  = function_exists('determine_locale')
            ? determine_locale()
            : get_locale();
        $bundled = REST_ROUTES_PLUGIN_PATH . '/languages/rest-routes-' . $locale . '.mo';

        if (is_readable($bundled)) {
            return $bundled;
        }

        return $mofile;
    }
}
