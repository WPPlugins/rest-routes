<?php

namespace RestRoutes\Hooks\REST\Actions\DisplayData\Parser;

use RestRoutes\Hooks\REST\Actions\ICallbackParser;
use RestRoutes\Hooks\REST\Actions\IRouteCallback;

class Ordering implements ICallbackParser
{

    public function parse(
        array $args,
        \WP_REST_Request $request_data,
        array $endpoint
    ) {
        if (isset($endpoint['order'])) {
            $args = $this->buildOrdering(
                $args,
                $request_data,
                $endpoint['order'],
                'order'
            );
        }

        if (isset($endpoint['orderby'])) {
            $args = $this->buildOrdering(
                $args,
                $request_data,
                $endpoint['orderby'],
                'orderby'
            );
        }

        return $args;
    }

    private function buildOrdering(
        $args,
        \WP_REST_Request $data,
        $fields,
        $field
    ) {
        if ($fields[0]['fields'][0]['value'] === '') {
            return $args;
        }

        $value = $data->get_param($fields[0]['fields'][2]['value']);

        if (
            $fields[0]['fields'][IRouteCallback::SOURCE_TYPE]['value']
            === 'fixedValue'
        ) {
            $value = $fields[0]['fields'][IRouteCallback::FIXED_VALUE]['value'];
        }

        if (! $value) {
            return $args;
        }

        if ($value === 'custom_field') {
            $args['meta_key'] = $fields[0]['fields'][3]['value'];
            $args['orderby'] = 'meta_value';
        } else {
            $args[$field] = $value;
        }

        return $args;
    }
}
