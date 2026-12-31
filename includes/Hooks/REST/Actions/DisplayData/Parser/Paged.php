<?php

declare(strict_types=1);

namespace RestRoutes\Hooks\REST\Actions\DisplayData\Parser;

if (! defined('ABSPATH')) {
    exit;
}

use RestRoutes\Helpers\FieldValueParser;
use RestRoutes\Hooks\REST\Actions\ICallbackParser;

class Paged implements ICallbackParser
{
    public function parse(
        array $args,
        \WP_REST_Request $request_data,
        array $endpoint
    ) {
        $currentPage = (int) FieldValueParser::getValue($request_data, $endpoint['pagination'][0] ?? []);
        $limit       = (int) FieldValueParser::getValue($request_data, $endpoint['limit'][0] ?? []);

        if ($currentPage) {
            $args['offset'] = ($currentPage - 1) * $limit;
        }

        return $args;
    }
}
