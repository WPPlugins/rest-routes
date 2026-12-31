<?php

declare(strict_types=1);

namespace RestRoutes\Repository;

if (! defined('ABSPATH')) {
    exit;
}

use RestRoutes\CustomTable\DbConnection;
use RestRoutes\Helpers\SqlIdentifier;

class CustomTable
{
    private $wpdb;

    public function __construct(\wpdb $wpdb)
    {
        $this->wpdb = $wpdb;
    }

    public function getAllTablesWithColumns()
    {
        $this->wpdb = (new DbConnection($this->wpdb))->create();

        $res = [];
        foreach ($this->getAllTables() as $table) {
            $res[$table] = $this->getColumnsFromTable($table);
        }
        return $res;
    }

    public function getAllTables()
    {
        $tables = $this->wpdb->get_results(
            'SHOW TABLES',
            ARRAY_A
        );

        $tables = array_map(static function ($table) {
            return array_values($table)[0];
        }, $tables);

        return $this->getOnlyValidTables($tables);
    }

    private function getOnlyValidTables($tables)
    {
        $tablesToExclude = [
            'CHARACTER_SETS',
            'COLLATIONS',
            'COLLATION_CHARACTER_SET_APPLICABILITY',
            'COLUMNS',
            'COLUMN_PRIVILEGES',
            'ENGINES',
            'EVENTS',
            'FILES',
            'GLOBAL_STATUS',
            'GLOBAL_VARIABLES',
            'KEY_COLUMN_USAGE',
            'OPTIMIZER_TRACE',
            'PARAMETERS',
            'PARTITIONS',
            'PLUGINS',
            'PROCESSLIST',
            'PROFILING',
            'REFERENTIAL_CONSTRAINTS',
            'ROUTINES',
            'SCHEMATA',
            'SCHEMA_PRIVILEGES',
            'SESSION_STATUS',
            'SESSION_VARIABLES',
            'STATISTICS',
            'TABLES',
            'TABLESPACES',
            'TABLE_CONSTRAINTS',
            'TABLE_PRIVILEGES',
            'TRIGGERS',
            'USER_PRIVILEGES',
            'VIEWS',
        ];

        return array_values(array_filter(
            $tables,
            static function ($table) use ($tablesToExclude) {
                return SqlIdentifier::isValid($table)
                    && ! in_array($table, $tablesToExclude, true)
                    && false === strpos($table, 'INNODB');
            }
        ));
    }

    /**
     * @param string $table
     * @return array|list<string>|\WP_Error
     */
    public function getColumnsFromTable($table)
    {
        if (! SqlIdentifier::isValid($table)) {
            return new \WP_Error(
                'rest_routes_invalid_table',
                __('Invalid table name.', 'rest-routes'),
                ['status' => 400]
            );
        }

        $allowed = $this->getAllTables();

        if (! in_array($table, $allowed, true)) {
            return new \WP_Error(
                'rest_routes_unknown_table',
                __('Table is not in the allowlist of known tables.', 'rest-routes'),
                ['status' => 404]
            );
        }

        // Table name is allowlisted + SqlIdentifier-validated; cannot use prepare() for identifiers.
        $showColumnsSql = 'SHOW COLUMNS FROM ' . SqlIdentifier::quote($table);
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- $showColumnsSql uses allowlisted identifier only
        $columns = $this->wpdb->get_results($showColumnsSql, ARRAY_A);

        if (! is_array($columns)) {
            return [];
        }

        return $this->extractColumnName($columns);
    }

    private function extractColumnName($columns)
    {
        return array_map(
            static function ($column) {
                return $column['Field'];
            },
            $columns
        );
    }
}
