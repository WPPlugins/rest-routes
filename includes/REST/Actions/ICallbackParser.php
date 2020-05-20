<?php

namespace RestRoutes\REST\Actions;

interface ICallbackParser {

	/**
	 * @param array            $args
	 * @param \WP_REST_Request $request_data
	 * @param array            $data
	 *
	 * @return array
	 */
	public function parse( array $args, \WP_REST_Request $request_data, array $data );
}