<?php
/**
 * Favorite toggle block.
 *
 * @package HivePress\Blocks
 */

namespace HivePress\Blocks;

use HivePress\Helpers as hp;

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Favorite toggle block class.
 *
 * @class Favorite_Toggle
 */
class Favorite_Toggle extends Toggle {

	/**
	 * Class constructor.
	 *
	 * @param array $args Block arguments.
	 */
	public function __construct( $args = [] ) {
		$args = hp\merge_arrays(
			[
				'icon'     => 'heart',

				'captions' => [
					esc_html__( 'Add to Favorites', 'hivepress-favorites' ),
					esc_html__( 'Remove from Favorites', 'hivepress-favorites' ),
				],
			],
			$args
		);

		parent::__construct( $args );
	}

	/**
	 * Bootstraps block properties.
	 */
	protected function boot() {

		// Get listing.
		$listing = $this->get_context( 'listing' );

		if ( hp\is_class_instance( $listing, '\HivePress\Models\Listing' ) ) {

			// Set URL.
			$this->url = hivepress()->router->get_url(
				'listing_favorite_action',
				[
					'listing_id' => $listing->get_id(),
				]
			);

			// Set active flag.
			if ( in_array( $listing->get_id(), hivepress()->request->get_context( 'favorite_ids', [] ), true ) ) {
				$this->active = true;
			}

			// Add favorite count.
			if ( get_option( 'hp_listing_display_favorite_count' ) && $listing->get_favorite_count() > 0 ) {
				$favorite_count = $listing->get_favorite_count() - (int) $this->active;

				$favorite_counts = [
					array_key_first( $this->captions ) => $favorite_count,
					array_key_last( $this->captions )  => $favorite_count + 1,
				];

				// Set captions.
				foreach ( $favorite_counts as $index => $count ) {
					if ( 'icon' === $this->view ) {
						$this->captions[ $index ] = $count > 0 ? number_format_i18n( $count ) : '';
					} elseif ( $count > 0 ) {
						$this->captions[ $index ] .= ' (' . number_format_i18n( $count ) . ')';
					}
				}

				// Set view.
				if ( 'icon' === $this->view ) {
					$this->view = 'link';
				}
			}
		}

		parent::boot();
	}
}
