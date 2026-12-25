<?php
/**
 * Settings configuration.
 *
 * @package HivePress\Configs
 */

use HivePress\Helpers as hp;

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

return [
	'listings' => [
		'sections' => [
			'display' => [
				'fields' => [
					'listing_display_favorite_count' => [
						'label'       => esc_html__( 'Favorites', 'hivepress-favorites' ),
						'caption'     => esc_html__( 'Display favorite count', 'hivepress-favorites' ),
						'description' => esc_html__( 'Check this option to display the number of favorites for each listing and allow sorting by it.', 'hivepress-favorites' ),
						'type'        => 'checkbox',
						'_order'      => 110,
					],
				],
			],
		],
	],
];
