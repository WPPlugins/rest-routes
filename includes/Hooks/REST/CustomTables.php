<?php

declare(strict_types=1);

namespace RestRoutes\Hooks\REST;

if (! defined('ABSPATH')) {
    exit;
}

use RestRoutes\Capabilities\ManageRoutes;
use RestRoutes\Repository\CustomTable;

class CustomTables extends \WP_REST_Controller
{
    private $customTableRepository;

    public function __construct(CustomTable $customTableRepository)
    {
        $this->namespace             = 'rest-routes/v2';
        $this->customTableRepository = $customTableRepository;
    }

    public function registerHooks()
    {
        add_action('rest_api_init', array($this, 'registerRoutes'));
    }

    public function registerRoutes()
    {
        register_rest_route(
            $this->namespace,
            '/' . 'custom-tables/tables',
            array(
                array(
                    'methods'             => \WP_REST_Server::READABLE,
                    'callback'            => array($this, 'getTables'),
                    'permission_callback' => array($this, 'adminPermissionsCheck'),
                ),
                'schema' => array($this, 'get_public_item_schema'),
            )
        );

        register_rest_route(
            $this->namespace,
            '/' . 'custom-tables/tables/(?P<table_name>[A-Za-z0-9_]+)',
            array(
                array(
                    'methods'             => \WP_REST_Server::READABLE,
                    'callback'            => array($this, 'getColumns'),
                    'permission_callback' => array($this, 'adminPermissionsCheck'),
                    'args'                => array(
                        'table_name' => array(
                            'required'          => true,
                            'type'              => 'string',
                            'sanitize_callback' => 'sanitize_key',
                            'validate_callback' => static function ($value) {
                                return is_string($value)
                                    && (bool) preg_match('/^[A-Za-z0-9_]+$/', $value);
                            },
                        ),
                    ),
                ),
                'schema' => array($this, 'get_public_item_schema'),
            )
        );

        register_rest_route(
            $this->namespace,
            '/' . 'custom-tables/tables-full/',
            array(
                array(
                    'methods'             => \WP_REST_Server::READABLE,
                    'callback'            => array($this, 'getFullTables'),
                    'permission_callback' => array($this, 'adminPermissionsCheck'),
                ),
                'schema' => array($this, 'get_public_item_schema'),
            )
        );
    }

    /**
     * Schema / custom-table discovery is admin UI only.
     *
     * @param \WP_REST_Request $request
     * @return true|\WP_Error
     */
    public function adminPermissionsCheck($request)
    {
        return ManageRoutes::permissionOrError(
            'rest_forbidden',
            __('Sorry, you are not allowed to access custom table schema.', 'rest-routes')
        );
    }

    public function getFullTables()
    {
        return $this->customTableRepository->getAllTablesWithColumns();
    }

    public function getTables()
    {
        return $this->customTableRepository->getAllTables();
    }

    public function getColumns(\WP_REST_Request $request)
    {
        return $this->customTableRepository->getColumnsFromTable(
            (string) $request->get_param('table_name')
        );
    }
}
