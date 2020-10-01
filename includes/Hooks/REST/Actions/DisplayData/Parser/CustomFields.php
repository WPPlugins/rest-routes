<?php

namespace RestRoutes\Hooks\REST\Actions\DisplayData\Parser;

use RestRoutes\Helpers\DynamicSourcesParser;
use RestRoutes\Hooks\REST\Actions\DisplayData\MetaGroupRelation;
use RestRoutes\Hooks\REST\Actions\ICallbackParser;
use RestRoutes\Hooks\REST\Actions\IRouteCallback;

class CustomFields implements ICallbackParser
{

    public function parse(
        array $args,
        \WP_REST_Request $request_data,
        array $endpoint
    ) {
        if (! $endpoint['customFields']) {
            return $args;
        }

        $groups   = [];
        $no_group = [];

        foreach ($endpoint['customFields'] as $field) {
            $value = $request_data->get_param(
                $field['fields'][IRouteCallback::CUSTOM_FIELD_PARAMETER_KEY]['value']
            );

            if (
                $field['fields'][IRouteCallback::SOURCE_TYPE]['value']
                === 'fixedValue'
            ) {
                $value = $field['fields'][IRouteCallback::FIXED_VALUE]['value'];
            }

            if (false !== strpos($field['fields'][1]['value'], '%%')) {
                $value = (new DynamicSourcesParser())->parse($field['fields'][1]['value'], $field['fields'][5]['value']);
            }

            if (! $value) {
                continue;
            }

            if ($field['fields'][IRouteCallback::CUSTOM_FIELD_GROUP_KEY]['value']) {
                if (! isset($groups[$field['fields'][IRouteCallback::CUSTOM_FIELD_GROUP_KEY]['value']]['relation'])) {
                    $groups[$field['fields'][IRouteCallback::CUSTOM_FIELD_GROUP_KEY]['value']]['relation']
                        = (new MetaGroupRelation())->get(
                            $endpoint['queryGroups'],
                            $field['fields'][6]['value']
                        );
                }
                $groups[$field['fields'][IRouteCallback::CUSTOM_FIELD_GROUP_KEY]['value']][]
                    = array(
                    'key'     => $field['fields'][IRouteCallback::CUSTOM_FIELD_KEY]['value'],
                    'value'   => $value,
                    'compare' => $field['fields'][IRouteCallback::CUSTOM_FIELD_COMPARE_KEY]['value'],
                    );
            } else {
                $no_group[] = array(
                    'key'     => $field['fields'][IRouteCallback::CUSTOM_FIELD_KEY]['value'],
                    'value'   => $value,
                    'compare' => $field['fields'][IRouteCallback::CUSTOM_FIELD_COMPARE_KEY]['value'],
                );
            }
        }

        $args['meta_query'] = array(
            'relation' => $endpoint['mainRelationType'],
        );

        $args['meta_query'] = array_merge(
            $args['meta_query'],
            $no_group,
            $groups
        );

        return $args;
    }
}
