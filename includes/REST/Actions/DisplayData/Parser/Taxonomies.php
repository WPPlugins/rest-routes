<?php

namespace RestRoutes\REST\Actions\DisplayData\Parser;

use RestRoutes\REST\Actions\DisplayData\MetaGroupRelation;
use RestRoutes\REST\Actions\ICallbackParser;
use RestRoutes\REST\Actions\IRouteCallback;

class Taxonomies implements ICallbackParser {

	public function parse( array $args, \WP_REST_Request $request_data, array $data ) {
		if ( ! $data['taxonomies'] ) {
			return $args;
		}

		$groups   = [];
		$no_group = [];

		foreach ( $data['taxonomies'] as $field ) {
			$value = $request_data->get_param( $field['fields'][5]['value'] );

			if ( $field['fields'][ IRouteCallback::SOURCE_TYPE ]['value'] === 'fixedValue' ) {
				$value = $field['fields'][ IRouteCallback::FIXED_VALUE ]['value'];
			}

			if ( $field['fields'][ IRouteCallback::TAX_GROUP_KEY ]['value'] ) {
				if ( ! isset( $groups[ $field['fields'][ IRouteCallback::TAX_GROUP_KEY ]['value'] ]['relation'] ) ) {
					$groups[ $field['fields'][ IRouteCallback::TAX_GROUP_KEY ]['value'] ]['relation'] = ( new MetaGroupRelation() )->get( $data['queryGroups'], $field['fields'][4]['value'] );
				}
				$groups[ $field['fields'][ IRouteCallback::TAX_GROUP_KEY ]['value'] ][] = array(
					'taxonomy' => $field['fields'][ IRouteCallback::TAX_TAXONOMY_KEY ]['value'],
					'field'    => $field['fields'][ IRouteCallback::TAX_FIELD_KEY ]['value'],
					'terms'    => explode( ',', $value ),
				);
			} else {
				$no_group[] = array(
					'taxonomy' => $field['fields'][ IRouteCallback::TAX_TAXONOMY_KEY ]['value'],
					'field'    => $field['fields'][ IRouteCallback::TAX_FIELD_KEY ]['value'],
					'terms'    => implode( ',', $value ),
				);
			}
		}

		$args['tax_query'] = array(
			'relation' => $data['taxonomyRelationType'],
		);

		$args['tax_query'] = array_merge( $args['tax_query'], $no_group, $groups );

		return $args;
	}
}