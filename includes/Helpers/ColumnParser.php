<?php

declare(strict_types=1);

namespace RestRoutes\Helpers;

if (! defined('ABSPATH')) {
    exit;
}

class ColumnParser
{
    public static function getColumns($fields, $request, $group)
    {
        global $wpdb;

        $columns = self::buildColumns($fields, $request, $group);

        $columnsOutput = [];
        foreach ($columns as $val) {
            if (! SqlIdentifier::isValid($val['key'])) {
                continue;
            }

            $columnKey       = SqlIdentifier::quote($val['key']);
            $columnValue     = $wpdb->prepare('%s', (string) $val['value']);
            $columnsOutput[] = "{$columnKey}={$columnValue}";
        }

        return $columnsOutput;
    }

    public static function buildColumns($fields, $request, $group)
    {
        $columns = [];

        foreach ($fields[ $group ] as $field) {
            $value = FieldValueParser::getValue($request, $field);

            if (isset($field['fields'][4]) && $field['fields'][4]) {
                if ($field['fields'][4]['value'] === 'json') {
                    $value = json_encode($value);
                }

                if ($field['fields'][4]['value'] === 'serialized') {
                    $value = serialize($value);
                }
            }

            $columns[] = [ 'key' => $field['name'][0], 'value' => $value ];
        }

        return $columns;
    }
}
