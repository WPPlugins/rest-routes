<?php

namespace RestRoutes\REST\Actions\DisplayData\Parser;

class Output {

	const DEFAULT_FIELDS_WP_POST = array(
		'post_title',
		'ID',
		'post_author',
		'post_date',
		'post_date_gmt',
		'post_content',
		'post_title',
		'post_excerpt',
		'post_status',
		'comment_status',
		'ping_status',
		'post_password',
		'post_name',
		'to_ping',
		'pinged',
		'post_modified',
		'post_modified_gmt',
		'post_content_filtered',
		'post_parent',
		'guid',
		'menu_order',
		'post_type',
		'post_mime_type',
		'comment_count',
	);

	public function parse( $data, $results ) {
		if ( ! $data['output'] ) {
			return $results;
		}

		$newOutput = array();

		foreach ( $results as $post ) {
			$newData = [];
			foreach ( $data['output'] as $outputField ) {
				$wp_post_field = in_array( $outputField['name'], self::DEFAULT_FIELDS_WP_POST, true ) ? $outputField['name'] : null;
				if ( $wp_post_field ) {
					$newData[ $wp_post_field ] = $post->$wp_post_field;
				} elseif ( $outputField['name'] === 'custom-field' ) {
					$newData[ $outputField['fields'][0]['value'] ] = get_post_meta( $post->ID, $outputField['fields'][0]['value'] );
				} elseif ( $outputField['name'] === 'taxonomy' ) {
					$terms = wp_get_post_terms( $post->ID, $outputField['fields'][0]['value'] );

					if ( $terms ) {
						foreach ( $terms as $term ) {
							$newData[ $outputField['fields'][0]['value'] ][] = [
								$outputField['fields'][1]['value'] => $term->{$outputField['fields'][1]['value']}
							];
						}
					}
				}
			}
			$newOutput[] = $newData;
		}

		return $newOutput;
	}
}