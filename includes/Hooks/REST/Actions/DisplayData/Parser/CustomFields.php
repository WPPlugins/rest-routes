<?php

namespace RestRoutes\Hooks\REST\Actions\DisplayData\Parser;

use RestRoutes\Helpers\DynamicSourcesParser;
use RestRoutes\Helpers\FieldValueParser;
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

            $value  = $request_data->get_param(FieldValueParser::getFieldValue($field['fields'], 'parameters'));
            $source = FieldValueParser::getFieldValue($field['fields'], 'source');

            if ($source === 'fixedValue') {
                $value = FieldValueParser::getFieldValue($field['fields'], 'value');
            }

            if($source === 'dynamic') {
                $value = FieldValueParser::getValue($request_data, $field);
            }

            if (false !== strpos(FieldValueParser::getFieldValue($field['fields'], 'value'), '%%')) {

                $value = (new DynamicSourcesParser())->parse(
                    FieldValueParser::getFieldValue($field['fields'], 'value'),
                    FieldValueParser::getFieldValue($field['fields'], 'type')
                );

            }

            if (! $value) {
                continue;
            }

            $cfGroup = FieldValueParser::getFieldValue($field['fields'], 'queryGroup');
            $key     = FieldValueParser::getFieldValue($field['fields'], 'customFieldName');
            $compare = FieldValueParser::getFieldValue($field['fields'], 'compare');

            if ($cfGroup) {
                if (! isset($groups[$cfGroup]['relation'])) {
                    $groups[$cfGroup]['relation']
                        = (new MetaGroupRelation())->get(
                            $endpoint['queryGroups'],
                            $cfGroup
                        );
                }

                $groups[$cfGroup][]
                    = array(
                    'key'     => $key,
                    'value'   => $value,
                    'compare' => $compare,
                    );
            } else {
                $no_group[] = array(
                    'key'     => $key,
                    'value'   => $value,
                    'compare' => $compare,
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
