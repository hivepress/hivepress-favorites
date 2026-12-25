<?php
/**
 * Favorite component.
 *
 * @package HivePress\Components
 */

namespace HivePress\Components;

use HivePress\Models;

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Favorite component class.
 *
 * @class Favorite
 */
final class Favorite extends Component {

	/**
	 * Class constructor.
	 *
	 * @param array $args Component arguments.
	 */
	public function __construct( $args = [] ) {

		// Update favorite counts.
		add_action( 'hivepress/v1/components/favorite/update_counts', [ $this, 'update_favorite_counts' ] );

		// Schedule favorite count update.
		add_action( 'add_option_hp_listing_display_favorite_count', [ $this, 'schedule_favorite_count_update' ], 10, 2 );
		add_action( 'update_option_hp_listing_display_favorite_count', [ $this, 'schedule_favorite_count_update' ], 10, 2 );
		add_action( 'add_option_hp_listing_enable_favorite_sorting', [ $this, 'schedule_favorite_count_update' ], 10, 2 );
		add_action( 'update_option_hp_listing_enable_favorite_sorting', [ $this, 'schedule_favorite_count_update' ], 10, 2 );

		if ( get_option( 'hp_listing_display_favorite_count' ) || get_option( 'hp_listing_enable_favorite_sorting' ) ) {

			// Add listing attributes.
			add_filter( 'hivepress/v1/models/listing/attributes', [ $this, 'add_listing_attributes' ] );

			// Update favorite count.
			add_action( 'hivepress/v1/models/favorite/create', [ $this, 'update_favorite' ], 10, 2 );
			add_action( 'hivepress/v1/models/favorite/delete', [ $this, 'update_favorite' ], 10, 2 );
		}

		// Delete favorites.
		add_action( 'hivepress/v1/models/user/delete', [ $this, 'delete_favorites' ] );

		if ( ! is_admin() ) {

			// Set favorites.
			add_action( 'init', [ $this, 'set_favorites' ], 100 );

			// Alter account menu.
			add_filter( 'hivepress/v1/menus/user_account', [ $this, 'alter_account_menu' ] );

			// Alter templates.
			add_filter( 'hivepress/v1/templates/listing_view_block', [ $this, 'alter_listing_view_block' ] );
			add_filter( 'hivepress/v1/templates/listing_view_page', [ $this, 'alter_listing_view_page' ] );
		}

		parent::__construct( $args );
	}

	/**
	 * Updates favorite count.
	 *
	 * @param object $listing Listing object.
	 * @param array  $excluded_ids Excluded favorite IDs.
	 */
	protected function update_favorite_count( $listing, $excluded_ids = [] ) {

		// Get favorite count.
		$favorite_count = Models\Favorite::query()->filter(
			[
				'listing'    => $listing->get_id(),
				'id__not_in' => $excluded_ids,
			]
		)->get_count();

		// Check favorite count.
		if ( (int) $listing->get_favorite_count() === $favorite_count ) {
			return;
		}

		// Update favorite count.
		$listing->set_favorite_count( $favorite_count )->save_favorite_count();
	}

	/**
	 * Updates favorite counts.
	 *
	 * @param int $batch Batch number.
	 */
	public function update_favorite_counts( $batch = 0 ) {

		// Check settings.
		if ( ! get_option( 'hp_listing_display_favorite_count' ) && ! get_option( 'hp_listing_enable_favorite_sorting' ) ) {
			return;
		}

		// Get listings.
		$listings = Models\Listing::query()->limit( 100 )->offset( 100 * $batch )->get()->serialize();

		if ( ! $listings ) {
			return;
		}

		// Update favorite counts.
		foreach ( $listings as $listing ) {
			$this->update_favorite_count( $listing );
		}

		// Schedule next batch.
		hivepress()->scheduler->add_action( 'hivepress/v1/components/favorite/update_counts', [ $batch + 1 ] );
	}

	/**
	 * Schedules favorite count update.
	 *
	 * @param mixed $old_value Old value.
	 * @param mixed $value New value.
	 */
	public function schedule_favorite_count_update( $old_value, $value ) {
		if ( $value ) {
			hivepress()->scheduler->add_action( 'hivepress/v1/components/favorite/update_counts' );
		}
	}

	/**
	 * Adds listing attributes.
	 *
	 * @param array $attributes Attributes.
	 * @return array
	 */
	public function add_listing_attributes( $attributes ) {
		$attributes['favorite_count'] = [
			'protected'  => true,
			'sortable'   => (bool) get_option( 'hp_listing_enable_favorite_sorting' ),

			'edit_field' => [
				'label'     => esc_html__( 'Favorites', 'hivepress-favorites' ),
				'type'      => 'number',
				'min_value' => 0,
			],
		];

		return $attributes;
	}

	/**
	 * Updates favorite.
	 *
	 * @param int    $favorite_id Favorite ID.
	 * @param object $favorite Favorite object.
	 */
	public function update_favorite( $favorite_id, $favorite ) {

		// Get listing.
		$listing = $favorite->get_listing();

		if ( ! $listing ) {
			return;
		}

		// Update favorite count.
		$this->update_favorite_count( $listing, strpos( current_action(), 'delete' ) ? [ $favorite_id ] : [] );
	}

	/**
	 * Deletes favorites.
	 *
	 * @param int $user_id User ID.
	 */
	public function delete_favorites( $user_id ) {
		Models\Favorite::query()->filter(
			[
				'user' => $user_id,
			]
		)->delete();
	}

	/**
	 * Sets favorites.
	 */
	public function set_favorites() {

		// Check authentication.
		if ( ! is_user_logged_in() ) {
			return;
		}

		// Set query.
		$query = Models\Favorite::query()->filter(
			[
				'user' => get_current_user_id(),
			]
		)->order( [ 'added_date' => 'desc' ] );

		// Get cached IDs.
		$favorite_ids = hivepress()->cache->get_user_cache( get_current_user_id(), array_merge( $query->get_args(), [ 'fields' => 'listing_ids' ] ), 'models/favorite' );

		if ( is_null( $favorite_ids ) ) {

			// Get favorite IDs.
			$favorite_ids = array_map(
				function( $favorite ) {
					return $favorite->get_listing__id();
				},
				$query->get()->serialize()
			);

			// Cache IDs.
			if ( count( $favorite_ids ) <= 1000 ) {
				hivepress()->cache->set_user_cache( get_current_user_id(), array_merge( $query->get_args(), [ 'fields' => 'listing_ids' ] ), 'models/favorite', $favorite_ids );
			}
		}

		// Set request context.
		hivepress()->request->set_context( 'favorite_ids', $favorite_ids );
	}

	/**
	 * Alters account menu.
	 *
	 * @param array $menu Menu arguments.
	 * @return array
	 */
	public function alter_account_menu( $menu ) {
		if ( Models\Listing::query()->filter(
			[
				'status' => 'publish',
				'id__in' => hivepress()->request->get_context( 'favorite_ids', [] ),
			]
		)->get_first_id() ) {
			$menu['items']['listings_favorite'] = [
				'route'  => 'listings_favorite_page',
				'_order' => 20,
			];
		}

		return $menu;
	}

	/**
	 * Alters listing view block.
	 *
	 * @param array $template Template arguments.
	 * @return array
	 */
	public function alter_listing_view_block( $template ) {
		return hivepress()->template->merge_blocks(
			$template,
			[
				'listing_actions_primary' => [
					'blocks' => [
						'listing_favorite_toggle' => [
							'type'       => 'favorite_toggle',
							'view'       => 'icon',
							'_order'     => 20,

							'attributes' => [
								'class' => [ 'hp-listing__action', 'hp-listing__action--favorite' ],
							],
						],
					],
				],
			]
		);
	}

	/**
	 * Alters listing view page.
	 *
	 * @param array $template Template arguments.
	 * @return array
	 */
	public function alter_listing_view_page( $template ) {
		return hivepress()->template->merge_blocks(
			$template,
			[
				'listing_actions_secondary' => [
					'blocks' => [
						'listing_favorite_toggle' => [
							'type'       => 'favorite_toggle',
							'_order'     => 20,

							'attributes' => [
								'class' => [ 'hp-listing__action', 'hp-listing__action--favorite' ],
							],
						],
					],
				],
			]
		);
	}
}
