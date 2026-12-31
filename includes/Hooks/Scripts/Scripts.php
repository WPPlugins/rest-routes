<?php

declare(strict_types=1);

namespace RestRoutes\Hooks\Scripts;

if (! defined('ABSPATH')) {
    exit;
}

use RestRoutes\Capabilities\CapList;
use RestRoutes\Hooks\IHook;
use RestRoutes\Hooks\REST\CustomRoutes;

class Scripts implements IHook
{
    private $cap_list;

    public function __construct(CapList $cap_list)
    {
        $this->cap_list = $cap_list;
    }

    public function registerHooks()
    {
        // Read-only admin screen routing: decide whether to enqueue assets.
        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- Display-only GET routing; no state change.
        $page = isset($_GET['page'])
            ? sanitize_text_field(wp_unslash($_GET['page']))
            : '';
        // phpcs:enable WordPress.Security.NonceVerification.Recommended

        if (
            in_array(
                $page,
                array('rest-routes-add-new', 'edit-rest-route'),
                true
            )
        ) {
            add_action(
                'admin_enqueue_scripts',
                array($this, 'enqueueResources')
            );
        }
    }

    public function enqueueResources()
    {
        $version = $this->getAssetVersion();

        
            $assetFile = REST_ROUTES_PLUGIN_PATH . '/dist-basic/js/custom-route/app.asset.php';
            $asset = file_exists($assetFile) ? include $assetFile : array(
                'dependencies' => array(),
                'version'      => $version,
            );
            $scriptDeps = array_values(array_unique(array_merge(
                array('wp-api', 'wp-element'),
                isset($asset['dependencies']) ? (array) $asset['dependencies'] : array()
            )));
            $version = isset($asset['version']) ? (string) $asset['version'] : $version;
            wp_enqueue_script(
                'custom-route',
                REST_ROUTES_PLUGIN_URL . '/dist-basic/js/custom-route/app.js',
                $scriptDeps,
                $version,
                true
            );
            wp_enqueue_style(
                'custom-route',
                REST_ROUTES_PLUGIN_URL . '/dist-basic/css/custom-route/styles.css',
                array(),
                $version
            );
        
        wp_set_script_translations(
            'custom-route',
            'rest-routes',
            REST_ROUTES_PLUGIN_PATH . '/languages'
        );

        wp_localize_script('custom-route', 'capList', $this->cap_list->get());
        wp_localize_script(
            'custom-route',
            'restRoutesPostTypes',
            array_values(get_post_types())
        );
        wp_localize_script(
            'custom-route',
            'restRoutesRoles',
            $this->getRoles()
        );
        wp_localize_script(
            'custom-route',
            'restRoutesTaxonomies',
            $this->mapTaxonomies(get_taxonomies([], 'objects'))
        );

        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- Display-only GET params for loading route editor state.
        $page = isset($_GET['page'])
            ? sanitize_text_field(wp_unslash($_GET['page']))
            : '';
        $routeId = isset($_GET['id']) ? absint($_GET['id']) : 0;
        // phpcs:enable WordPress.Security.NonceVerification.Recommended

        if ('edit-rest-route' === $page && $routeId > 0) {
            wp_localize_script(
                'custom-route',
                'routeSettings',
                get_post_meta($routeId, CustomRoutes::ROUTE_SETTINGS)
            );
            wp_localize_script('custom-route', 'routeId', ['id' => $routeId]);
        }
    }

    private function getAssetVersion(): string
    {
        if (! function_exists('get_file_data')) {
            return '5.6.0';
        }

        $pluginFile = REST_ROUTES_PLUGIN_PATH . '/rest-routes.php';
        $data = get_file_data($pluginFile, ['Version' => 'Version']);

        return isset($data['Version']) && $data['Version'] !== ''
            ? (string) $data['Version']
            : '5.6.0';
    }

    private function getRoles()
    {
        $roles = [];
        foreach (get_editable_roles() as $key => $role) {
            $roles[] = $key;
        }

        return $roles;
    }

    public function mapTaxonomies($taxonomies)
    {
        $res = [];

        foreach ($taxonomies as $tax) {
            $res[] = [
                'name'  => $tax->label,
                'value' => $tax->name,
            ];
        }

        return $res;
    }
}
