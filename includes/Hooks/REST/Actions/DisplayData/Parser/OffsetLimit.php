<?php

namespace RestRoutes\Hooks\REST\Actions\DisplayData\Parser;

use RestRoutes\Hooks\REST\Actions\ICallbackParser;
use RestRoutes\Hooks\REST\Actions\IRouteCallback;

class OffsetLimit implements ICallbackParser
{

    public function parse(
        array $args,
        \WP_REST_Request $request_data,
        array $endpoint
    ) {
        if (isset($endpoint['offset'])) {
            $args = $this->buildOffsetLimit(
                $args,
                $request_data,
                $endpoint['offset'],
                'offset'
            );
        }

        if (isset($endpoint['limit'])) {
            $args = $this->buildOffsetLimit(
                $args,
                $request_data,
                $endpoint['limit'],
                'posts_per_page'
            );
            $args = $this->buildOffsetLimit(
                $args,
                $request_data,
                $endpoint['limit'],
                'number'
            );
        }

        return $args;
    }

    private function buildOffsetLimit(
        $args,
        \WP_REST_Request $data,
        $fields,
        $field
    ) {
        if ($fields[0]['fields'][0]['value'] === '') {
            if ($field === 'posts_per_page') {
                $args['posts_per_page'] = -1;
            }
            return $args;
        }

        $value = $data->get_param($fields[0]['fields'][2]['value']);

        if (
            $fields[0]['fields'][IRouteCallback::SOURCE_TYPE]['value']
            === 'fixedValue'
        ) {
            $value = $fields[0]['fields'][IRouteCallback::FIXED_VALUE]['value'];
        }

        if ($field === 'posts_per_page') {
            $args[$field] = $value !== '' ? $value : -1;
        } else {
            $args[$field] = $value;
        }

        return $args;
    }
}
