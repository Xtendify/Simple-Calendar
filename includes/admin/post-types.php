<?php
/**
 * Admin Post Types
 *
 * @package SimpleCalendar\Admin
 */
namespace SimpleCalendar\Admin;

use SimpleCalendar\Abstracts\Calendar;

if (!defined('ABSPATH')) {
	exit();
}

/**
 * Admin post types.
 *
 * Handles admin views and custom content for post types and taxonomies in admin dashboard screens.
 *
 * @since 3.0.0
 */
class Post_Types
{
	/**
	 * Hook in tabs.
	 *
	 * @since 3.0.0
	 */
	public function __construct()
	{
		// Add meta boxes to custom content.
		new Meta_Boxes();

		// Add column headers in calendar feeds admin archives.
		add_filter('manage_calendar_posts_columns', [$this, 'add_calendar_feed_column_headers']);
		// Process column contents for calendar feeds.
		add_action('manage_calendar_posts_custom_column', [$this, 'calendar_feed_column_content'], 10, 2);

		// SC Event list table columns.
		add_filter('manage_sc-event_posts_columns', [$this, 'add_sc_event_column_headers']);
		add_action('manage_sc-event_posts_custom_column', [$this, 'sc_event_column_content'], 10, 2);
		add_filter('manage_edit-sc-event_sortable_columns', [$this, 'sc_event_sortable_columns']);
		add_action('pre_get_posts', [$this, 'sc_event_orderby']);
		add_action('restrict_manage_posts', [$this, 'sc_event_category_filters']);
		add_filter('parse_query', [$this, 'sc_event_category_query']);

		// Add actions in calendar feed rows.
		add_filter('post_row_actions', [$this, 'row_actions'], 10, 2);
		// Add bulk actions.
		add_action('admin_init', [$this, 'bulk_actions']);
		// Add single post actions from list view page.
		add_action('admin_init', [$this, 'single_post_action_from_list_view']);
		// Add content to edit calendars page.
		add_action('load-edit.php', [$this, 'edit_table_hooks']);

		// Default calendar post type content (default event template).
		add_filter('default_content', [$this, 'default_event_template'], 10, 2);

		// Explain that the calendar editor is the event template.
		add_action('edit_form_after_title', [$this, 'event_template_editor_notice']);

		// Add a clear cache link in submit post box.
		add_action('post_submitbox_misc_actions', [$this, 'clear_cache_button']);

		// Add media button to post editor for adding a shortcode.
		add_action('media_buttons', [$this, 'add_shortcode_button'], 100);
		add_action('edit_form_after_editor', [$this, 'add_shortcode_panel'], 100);
	}

	/**
	 * Add column headers to Calendar feeds custom post type page.
	 *
	 * @since  3.0.0
	 *
	 * @param  array $columns Default columns.
	 *
	 * @return array Filtered output.
	 */
	public function add_calendar_feed_column_headers($columns)
	{
		// New columns.
		$feed_info = ['feed' => __('Events Source', 'google-calendar-events')];
		$calendar_info = ['calendar' => __('Calendar Type', 'google-calendar-events')];
		$shortcode = ['shortcode' => __('Shortcode', 'google-calendar-events')];

		// Merge with existing columns and rearrange.
		$columns =
			array_slice($columns, 0, 2, true) +
			$feed_info +
			$calendar_info +
			$shortcode +
			array_slice($columns, 2, null, true);

		return $columns;
	}

	/**
	 * Fill out the Calendar feed post type columns.
	 *
	 * @since  3.0.0
	 *
	 * @param  string $column_name Column identifier.
	 * @param  int    $post_id     The calendar feed post id.
	 *
	 * @return void
	 */
	public function calendar_feed_column_content($column_name, $post_id)
	{
		switch ($column_name) {
			case 'feed':
				$feed = simcal_get_feed($post_id);
				echo isset($feed->name) ? esc_html($feed->name) : '&mdash;';
				break;

			case 'calendar':
				$info = '&mdash;';

				if ($terms = wp_get_object_terms($post_id, 'calendar_type')) {
					$calendar_type = sanitize_title(current($terms)->name);
					$calendar = simcal_get_calendar($calendar_type);

					if ($calendar instanceof Calendar) {
						$info = $calendar->name;
						$views = get_post_meta($post_id, '_calendar_view', true);
						$view = isset($views[$calendar->type]) ? $views[$calendar->type] : '';

						if (isset($calendar->views[$view])) {
							$info .= ' &rarr; ' . $calendar->views[$view];
						}
					}
				}

				echo wp_kses_post($info);
				break;

			case 'shortcode':
				simcal_print_shortcode_tip($post_id);
				break;
		}
	}

	/**
	 * Add column headers to the SC Event list table.
	 *
	 * @since 4.2.0
	 *
	 * @param array $columns Default columns.
	 *
	 * @return array
	 */
	public function add_sc_event_column_headers($columns)
	{
		$new_columns = [];

		foreach ($columns as $key => $label) {
			$new_columns[$key] = $label;

			if ('title' === $key) {
				$new_columns['sc_event_location'] = __('Location', 'google-calendar-events');
				$new_columns['sc_event_start'] = __('Start', 'google-calendar-events');
				$new_columns['sc_event_end'] = __('End', 'google-calendar-events');
			}
		}

		return $new_columns;
	}

	/**
	 * Fill out the SC Event list table columns.
	 *
	 * @since 4.2.0
	 *
	 * @param string $column_name Column identifier.
	 * @param int    $post_id     SC Event post ID.
	 */
	public function sc_event_column_content($column_name, $post_id)
	{
		if (!in_array($column_name, ['sc_event_location', 'sc_event_start', 'sc_event_end'], true)) {
			return;
		}

		if ('sc_event_location' === $column_name) {
			$location = sanitize_text_field((string) get_post_meta($post_id, '_sc_event_location', true));
			echo $location ? esc_html($location) : '&mdash;';
			return;
		}

		$meta_key = 'sc_event_start' === $column_name ? '_sc_event_start' : '_sc_event_end';
		$timestamp = absint(get_post_meta($post_id, $meta_key, true));

		if ($timestamp <= 0) {
			echo '&mdash;';
			return;
		}

		$format = get_option('date_format') . ' ' . get_option('time_format');
		$utc = gmdate('Y-m-d H:i:s', $timestamp);

		echo esc_html(get_date_from_gmt($utc, $format));
	}

	/**
	 * Mark SC Event columns as sortable.
	 *
	 * @since 4.2.0
	 *
	 * @param array $columns Sortable columns.
	 *
	 * @return array
	 */
	public function sc_event_sortable_columns($columns)
	{
		$columns['sc_event_start'] = 'sc_event_start';
		$columns['sc_event_end'] = 'sc_event_end';

		return $columns;
	}

	/**
	 * Sort SC Events by start or end timestamp.
	 *
	 * @since 4.2.0
	 *
	 * @param \WP_Query $query Query.
	 */
	public function sc_event_orderby($query)
	{
		if (!is_admin() || !$query->is_main_query()) {
			return;
		}

		if ('sc-event' !== $query->get('post_type')) {
			return;
		}

		$orderby = $query->get('orderby');

		if ('sc_event_start' === $orderby) {
			$query->set('meta_key', '_sc_event_start');
			$query->set('orderby', 'meta_value_num');
		} elseif ('sc_event_end' === $orderby) {
			$query->set('meta_key', '_sc_event_end');
			$query->set('orderby', 'meta_value_num');
		}
	}

	/**
	 * Add a category dropdown to the SC Event list table.
	 *
	 * @since 4.2.0
	 *
	 * @param string $post_type Current post type.
	 */
	public function sc_event_category_filters($post_type)
	{
		if ('sc-event' !== $post_type) {
			return;
		}

		$selected = isset($_GET['sc_event_category']) ? absint($_GET['sc_event_category']) : 0;

		wp_dropdown_categories([
			'show_option_all' => __('All Event Categories', 'google-calendar-events'),
			'taxonomy' => 'sc-event-category',
			'name' => 'sc_event_category',
			'orderby' => 'name',
			'selected' => $selected,
			'hierarchical' => true,
			'show_count' => true,
			'hide_empty' => false,
			'value_field' => 'term_id',
		]);
	}

	/**
	 * Filter the SC Event list table by category.
	 *
	 * @since 4.2.0
	 *
	 * @param \WP_Query $query Query.
	 */
	public function sc_event_category_query($query)
	{
		global $pagenow;

		if (!is_admin() || 'edit.php' !== $pagenow || !$query->is_main_query()) {
			return;
		}

		if ('sc-event' !== $query->get('post_type')) {
			return;
		}

		$term_id = isset($_GET['sc_event_category']) ? absint($_GET['sc_event_category']) : 0;

		if ($term_id <= 0) {
			return;
		}

		$tax_query = $query->get('tax_query');
		if (!is_array($tax_query)) {
			$tax_query = [];
		}

		$tax_query[] = [
			'taxonomy' => 'sc-event-category',
			'field' => 'term_id',
			'terms' => [$term_id],
		];

		$query->set('tax_query', $tax_query);
	}

	/**
	 * Add actions to Calendar feed post type row view.
	 *
	 * @since  3.0.0
	 *
	 * @param  array    $actions Default actions
	 * @param  \WP_Post $post    Post object.
	 *
	 * @return array Filtered output.
	 */
	public function row_actions($actions, $post)
	{
		// Add a clear feed cache action link.
		if ($post->post_type == 'calendar' && current_user_can('edit_posts')) {
			$nonce_feed_actions = wp_create_nonce('nonce_feed_actions');

			$actions['duplicate_feed'] =
				'<a href="' .
				esc_url(add_query_arg(['duplicate_feed' => $post->ID, 'nonce_feed_actions' => $nonce_feed_actions])) .
				'">' .
				__('Clone', 'google-calendar-events') .
				'</a>';
			$actions['clear_cache'] =
				'<a href="' .
				esc_url(add_query_arg(['clear_cache' => $post->ID, 'nonce_feed_actions' => $nonce_feed_actions])) .
				'">' .
				__('Clear Cache', 'google-calendar-events') .
				'</a>';
		}

		return $actions;
	}

	/**
	 * Check for clear cache or duplicate feed action for single post from list view
	 *
	 * @since 3.2.6
	 */
	public function single_post_action_from_list_view()
	{
		// Check user has permission to edit
		if (!current_user_can('edit_posts')) {
			return;
		}

		if (isset($_REQUEST['clear_cache']) || isset($_REQUEST['duplicate_feed'])) {
			$nonce_feed_actions = isset($_REQUEST['nonce_feed_actions']) ? esc_attr($_REQUEST['nonce_feed_actions']) : '';
			if (!wp_verify_nonce($nonce_feed_actions, 'nonce_feed_actions')) {
				return;
			}
		}

		// Clear an individual feed cache.
		// @todo Convert the clear cache request to ajax.
		if (isset($_REQUEST['clear_cache'])) {
			$id = intval($_REQUEST['clear_cache']);

			if ($id > 0) {
				simcal_delete_feed_transients($id);
			}

			wp_redirect(remove_query_arg('clear_cache'));
		}

		// Duplicate a feed post type.
		if (isset($_REQUEST['duplicate_feed'])) {
			if (!current_user_can('edit_posts')) {
				wp_redirect(remove_query_arg('duplicate_feed'));
				return;
			}
			$id = intval($_REQUEST['duplicate_feed']);

			if ($id > 0) {
				$this->duplicate_feed($id);
			}

			wp_redirect(remove_query_arg('duplicate_feed'));
		}
	}

	/**
	 * Bulk actions.
	 *
	 * @since 3.0.0
	 */
	public function bulk_actions()
	{
		// Check user has permission to edit
		if (!current_user_can('edit_posts')) {
			return;
		}

		$bulk_actions = new Bulk_Actions('calendar');

		$bulk_actions->register_bulk_action([
			'menu_text' => __('Clear cache', 'google-calendar-events'),
			'action_name' => 'clear_calendars_cache',
			'callback' => function ($post_ids) {
				$wpnonce = isset($_REQUEST['_wpnonce']) ? esc_attr($_REQUEST['_wpnonce']) : '';
				if (!wp_verify_nonce($wpnonce, '_wpnonce')) {
					return;
				}
				simcal_delete_feed_transients($post_ids);
			},
			'admin_notice' => __('Cache cleared.', 'google-calendar-events'),
		]);

		$bulk_actions->init();
	}

	/**
	 * Edit calendars table hooks.
	 *
	 * @since 3.0.0
	 * @internal
	 */
	public function edit_table_hooks()
	{
		$screen = simcal_is_admin_screen();

		if ('edit-calendar' == $screen) {
			add_action('in_admin_footer', function () {});
		}
	}

	/**
	 * Clone a feed post type.
	 *
	 * @since 3.0.0
	 *
	 * @param int $post_id
	 */
	private function duplicate_feed($post_id)
	{
		if (!wp_verify_nonce($_REQUEST['nonce_feed_actions'], 'nonce_feed_actions') || !current_user_can('edit_posts')) {
			return;
		}

		if ($duplicate = get_post(intval($post_id), 'ARRAY_A')) {
			if ('calendar' == $duplicate['post_type']) {
				$duplicate['post_title'] = $duplicate['post_title'] . ' (' . __('Copy', 'google-calendar-events') . ')';

				unset($duplicate['ID']);
				unset($duplicate['guid']);
				unset($duplicate['comment_count']);

				$duplicate_id = wp_insert_post($duplicate);

				$taxonomies = get_object_taxonomies($duplicate['post_type']);
				foreach ($taxonomies as $taxonomy) {
					$terms = wp_get_post_terms($post_id, $taxonomy, ['fields' => 'names']);
					wp_set_object_terms($duplicate_id, $terms, $taxonomy);
				}

				$custom_fields = get_post_custom($post_id);
				foreach ($custom_fields as $key => $value) {
					add_post_meta($duplicate_id, $key, maybe_unserialize($value[0]));
				}
			}
		}
	}

	/**
	 * Default event template builder content.
	 *
	 * @since  3.0.0
	 *
	 * @param  string   $content
	 * @param  \WP_Post $post
	 *
	 * @return string
	 */
	public function default_event_template($content, $post)
	{
		return 'calendar' == $post->post_type ? simcal_default_event_template() : $content;
	}

	/**
	 * Help text for the event template editor.
	 *
	 * @since 4.5.0
	 *
	 * @param \WP_Post $post Current post.
	 */
	public function event_template_editor_notice($post)
	{
		if (!($post instanceof \WP_Post) || 'calendar' !== $post->post_type) {
			return;
		}

		echo '<p class="simcal-event-template-help">' .
			esc_html__(
				'This editor is the event template. Use template tags such as [title], [when], and [location] to choose what each event displays.',
				'google-calendar-events',
			) .
			'</p>';
	}

	/**
	 * Clear cache button.
	 *
	 * @since 3.0.0
	 */
	public function clear_cache_button()
	{
		global $post, $post_type;

		if ($post_type == 'calendar' && isset($post->ID)) {
			echo '<a id="simcal-clear-cache" class="button" data-id="' .
				absint($post->ID) .
				' ">' .
				'<i class="simcal-icon-spinner simcal-icon-spin" style="display: none;"></i> ' .
				esc_html__('Clear cache', 'google-calendar-events') .
				'</a>';
		}
	}

	/**
	 * Add a shortcode button.
	 *
	 * Adds a button to add a calendar shortcode in WordPress content editor.
	 * Uses Thickbox. http://codex.wordpress.org/ThickBox
	 *
	 * @since 3.0.0
	 */
	public function add_shortcode_button()
	{
		$post_types = [];

		$settings = get_option('simple-calendar_settings_calendars');
		if (isset($settings['general']['attach_calendars_posts'])) {
			$post_types = $settings['general']['attach_calendars_posts'];
		}

		global $post_type;

		// Thickbox will ignore height and width, will adjust these in js.
		// @see https://core.trac.wordpress.org/ticket/17249
		if (in_array($post_type, $post_types)) { ?>
			<a href="#TB_inline?height=250&width=500&inlineId=simcal-insert-shortcode-panel" id="simcal-insert-shortcode-button" class="thickbox button insert-calendar add_calendar">
				<span class="wp-media-buttons-icon dashicons-before dashicons-calendar-alt"></span> <?php esc_html_e(
    	'Add Calendar',
    	'google-calendar-events',
    ); ?>
			</a>
			<?php }
	}

	/**
	 * Panel for the add shortcode media button.
	 *
	 * Prints the panel for choosing a calendar to insert as a shortcode in a page or post.
	 *
	 * @since 3.0.0
	 */
	public function add_shortcode_panel()
	{
		$calendars = simcal_get_calendars(); ?>
		<div id="simcal-insert-shortcode-panel" style="display:none;">
			<div class="simcal-insert-shortcode-panel">
				<h1><?php esc_html_e('Add Calendar', 'google-calendar-events'); ?></h1>
				<?php esc_html_e('Add a calendar to your post.', 'google-calendar-events'); ?>
				<?php if (!empty($calendars) && is_array($calendars)): ?>
					<p>
						<label for="simcal-choose-calendar">
							<?php $multiselect = count($calendars) > 15 ? ' simcal-field-select-enhanced' : ''; ?>
							<select id="simcal-choose-calendar"
							        class="simcal-field simcal-field-select<?php echo esc_attr($multiselect); ?>"
							        name="">
								<?php foreach ($calendars as $id => $title): ?>
									<option value="<?php echo esc_attr($id); ?>"><?php echo esc_html($title); ?></option>
								<?php endforeach; ?>
							</select>
						</label>
					</p>
					<p><input type="button" value="<?php esc_attr_e(
     	'Insert Calendar',
     	'google-calendar-events',
     ); ?>" id="simcal-insert-shortcode" class="button button-primary button-large" name="" /></p>
				<?php else: ?>
					<p><em><?php esc_html_e('Could not find any calendars to add to this post.', 'google-calendar-events'); ?></em></p>
					<strong><a href="post-new.php?post_type=calendar"><?php esc_html_e(
     	'Please add and configure new calendar first.',
     	'google-calendar-events',
     ); ?></a></strong>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}
}
