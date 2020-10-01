<?php

namespace RestRoutes\Helpers;

use RestRoutes\Hooks\REST\Actions\IRouteCallback;

class FieldValueParser
{

    public static function getValue(\WP_REST_Request $request, $field)
    {
        $value = self::getValueFromParameter($request, $field['fields']);

        if (self::isFixedValue($field['fields'])) {
            $value = $field['fields'][ IRouteCallback::FIXED_VALUE ]['value'];
        }

        if (self::isDynamicValue($field['fields'])) {
            $type = $field['fields'][3]['value'];
            self::processCurrentUser($type, $value);
            self::processCurrentDate($type, $value);
        }

        if (is_array($value)) {
            $value = array_map(function ($item) {
                return esc_sql(sanitize_text_field($item));
            }, $value);
        } else {
            $value = esc_sql(sanitize_text_field($value));
        }

        return $value;
    }

    private static function processCurrentDate($type, &$value)
    {
        if (false === strpos($type, 'current_date_')) {
            return;
        }

        $dateField = str_replace('current_date_', '', $type);

        if ('year' === $dateField) {
            $value = date('Y');
        }

        if ('month' === $dateField) {
            $value = date('m');
        }

        if ('day' === $dateField) {
            $value = date('d');
        }

        if ('date' === $dateField) {
            $value = date('Y-m-d');
        }

        if ('date_time' === $dateField) {
            $value = date('Y-m-d h:i:s');
        }

        if ('timestamp' === $dateField) {
            $value = strtotime(date('Y-m-d h:i:s'));
        }
    }

    private static function processCurrentUser($type, &$value)
    {
        if (false === strpos($type, 'current_user_')) {
            return;
        }

        $currentUser = get_current_user_id();

        if (! $currentUser) {
            return;
        }

        $currentUser = get_userdata( $currentUser );

        if (! $currentUser) {
            return;
        }

        $userField = str_replace('current_user_', '', $type);
        $userField = 'id' === $userField ? strtoupper( $userField ) : $userField;

        $value = $currentUser->$userField;
    }

    private static function isFixedValue($fields)
    {
        return 'fixedValue' === $fields[ IRouteCallback::SOURCE_TYPE ]['value'];
    }

    private static function isDynamicValue($fields)
    {
        return 'dynamic' === $fields[ IRouteCallback::SOURCE_TYPE ]['value'];
    }

    private static function getValueFromParameter(\WP_REST_Request $request, $fields)
    {
        return $request->get_param($fields[ IRouteCallback::PARAMETER_VALUE ]['value']);
    }
}
