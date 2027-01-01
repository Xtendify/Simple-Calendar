<?php
/**
 * Get Shortcode Meta Box
 *
 * @package SimpleCalendar/Admin
 */
namespace SimpleCalendar\Admin\Metaboxes;

use SimpleCalendar\Abstracts\Meta_Box;

if (!defined('ABSPATH')) {
	exit();
}

/**
 * Get a shortcode for the current calendar.
 *
 * @since 3.0.0
 */
class Get_Shortcode implements Meta_Box
{
	/**
	 * Output HTML.
	 *
	 * @since 3.0.0
	 *
	 * @param \WP_Post $post
	 */
	public static function html($post)
	{
		simcal_print_shortcode_tip($post->ID);

		// The block editor replaces the classic Publish box, which is where Clear cache lived.
		if (function_exists('use_block_editor_for_post') && use_block_editor_for_post($post)) {
			echo '<p class="simcal-block-editor-clear-cache">';
			echo '<a id="simcal-clear-cache" class="button" data-id="' .
				absint($post->ID) .
				'">' .
				'<i class="simcal-icon-spinner simcal-icon-spin" style="display: none;"></i> ' .
				esc_html__('Clear cache', 'google-calendar-events') .
				'</a>';
			echo '</p>';
		}
	}

	/**
	 * Save settings.
	 *
	 * @since 3.0.0
	 *
	 * @param int      $post_id
	 * @param \WP_Post $post
	 */
	public static function save($post_id, $post)
	{
		// This Meta Box does not have settings.
	}
}
