<?php
/**
 * Default Calendar - Admin
 *
 * @package    SimpleCalendar/Feeds
 */
namespace SimpleCalendar\Calendars\Admin;

if (!defined('ABSPATH')) {
	exit();
}

/**
 * Google Calendar feed admin.
 *
 * @since 3.0.0
 */
class Default_Calendar_Admin
{
	/**
	 * Hook in tabs.
	 *
	 * @since 3.0.0
	 */
	public function __construct()
	{
		if (simcal_is_admin_screen() !== false) {
			add_action('simcal_settings_meta_calendar_panel', [$this, 'add_settings_meta_calendar_panel'], 10, 1);
		}
		add_action('simcal_process_settings_meta', [$this, 'process_meta'], 10, 1);
	}

	/**
	 * Feed settings page fields.
	 *
	 * @since  3.0.0
	 *
	 * @return array
	 */
	public function settings_fields()
	{
		/*return array(
			'name' => __( 'Default Calendar', 'google-calendar-events' ),
			'description' => '',
			'fields' => array(
				'theme' => array(
					'type'      => 'select',
					'title'     => __( 'Default theme', 'google-calendar-events' ),
					'default'   => 'light',
					'options'   => array(
						'light' => __( 'Light', 'google-calendar-events' ),
						'dark'  => __( 'Dark', 'google-calendar-events' ),
					),
				),
				'today_color' => array(
					'type'        => 'standard',
					'subtype'     => 'color-picker',
					'title'       => __( 'Today default color', 'google-calendar-events' ),
					'default'   => '#FF0000',
				),
				'days_events_color' => array(
					'type'      => 'standard',
					'subtype'   => 'color-picker',
					'title'     => __( 'Days with events color', 'google-calendar-events' ),
					'default'   => '#000000',
				),
			),
		);*/

		return [];
	}

	/**
	 * Extend the calendar section panel of the settings meta box.
	 *
	 * @since  3.0.0
	 *
	 * @param int $post_id
	 */
	public function add_settings_meta_calendar_panel($post_id)
	{
		?>
		<table id="default-calendar-settings">
			<thead>
			<tr><th colspan="2"><?php esc_html_e('Default Calendar', 'google-calendar-events'); ?></th></tr>
			</thead>
			<tbody class="simcal-panel-section">

			<tr class="simcal-panel-field simcal-default-calendar-retro" style="display: none;">
				<th><?php esc_html_e('Visitor view switcher', 'google-calendar-events'); ?></th>
				<td>
					<p class="description">
						<?php esc_html_e(
      	'Visitors can switch this calendar between its grid and list from a dropdown in the header. It opens on the grid.',
      	'google-calendar-events',
      ); ?>
					</p>
				</td>
			</tr>
			<tr class="simcal-panel-field simcal-default-calendar-retro" style="display: none;">
				<th><label for="_default_calendar_retro_header_bg"><?php esc_html_e(
    	'Header Background',
    	'google-calendar-events',
    ); ?></label></th>
				<td>
					<?php
     $header_bg = get_post_meta($post_id, '_default_calendar_retro_header_bg', true);
     $header_bg_color = sanitize_hex_color(
     	(string) get_post_meta($post_id, '_default_calendar_retro_header_bg_color', true),
     );

     simcal_print_field([
     	'type' => 'checkbox',
     	'name' => '_default_calendar_retro_header_bg',
     	'id' => '_default_calendar_retro_header_bg',
     	'tooltip' => __(
     		'Add a background color to the calendar header that holds the month navigation and the view switcher.',
     		'google-calendar-events',
     	),
     	'value' => 'yes' == $header_bg ? 'yes' : 'no',
     ]);
     ?>
					<span id="simcal-retro-header-bg-color" style="<?php echo 'yes' == $header_bg ? '' : 'display: none;'; ?>">
						<?php simcal_print_field([
      	'type' => 'standard',
      	'subtype' => 'color-picker',
      	'name' => '_default_calendar_retro_header_bg_color',
      	'id' => '_default_calendar_retro_header_bg_color',
      	'value' => $header_bg_color
      		? $header_bg_color
      		: \SimpleCalendar\Calendars\Default_Calendar::RETRO_HEADER_BG_DEFAULT,
      ]); ?>
					</span>
				</td>
			</tr>
			<tr class="simcal-panel-field simcal-default-calendar-grid" style="display: none;">
				<th><label for="_default_calendar_event_bubbles_action"><?php esc_html_e(
    	'Event Bubbles',
    	'google-calendar-events',
    ); ?></label></th>
				<td>
					<?php
     $bubbles = get_post_meta($post_id, '_default_calendar_event_bubble_trigger', true);

     simcal_print_field([
     	'type' => 'radio',
     	'inline' => 'inline',
     	'name' => '_default_calendar_event_bubble_trigger',
     	'id' => '_default_calendar_event_bubble_trigger',
     	'tooltip' => __(
     		'Open event bubbles in calendar grid by clicking or hovering on event titles. On mobile devices it will always default to tapping.',
     		'google-calendar-events',
     	),
     	'value' => $bubbles ? $bubbles : 'hover',
     	'default' => 'hover',
     	'options' => [
     		'click' => __('Click', 'google-calendar-events'),
     		'hover' => __('Hover', 'google-calendar-events'),
     	],
     ]);
     ?>
				</td>
			</tr>
			<tr class="simcal-panel-field simcal-default-calendar-grid" style="display: none;">
				<th><label for="_default_calendar_trim_titles"><?php esc_html_e(
    	'Trim Event Titles',
    	'google-calendar-events',
    ); ?></label></th>
				<td>
					<?php
     $trim = get_post_meta($post_id, '_default_calendar_trim_titles', true);

     simcal_print_field([
     	'type' => 'checkbox',
     	'name' => '_default_calendar_trim_titles',
     	'id' => '_default_calendar_trim_titles',
     	'class' => ['simcal-field-show-next'],
     	'value' => 'yes' == $trim ? 'yes' : 'no',
     	'attributes' => [
     		'data-show-next-if-value' => 'yes',
     	],
     ]);

     simcal_print_field([
     	'type' => 'standard',
     	'subtype' => 'number',
     	'name' => '_default_calendar_trim_titles_chars',
     	'id' => '_default_calendar_trim_titles_chars',
     	'tooltip' => __(
     		'Shorten event titles in calendar grid to a specified length in characters.',
     		'google-calendar-events',
     	),
     	'class' => ['simcal-field-tiny'],
     	'value' =>
     		'yes' == $trim
     			? strval(max(absint(get_post_meta($post_id, '_default_calendar_trim_titles_chars', true)), 1))
     			: '20',
     	'attributes' => [
     		'min' => '1',
     	],
     ]);
     ?>
				</td>
			</tr>
			<tr class="simcal-panel-field simcal-default-calendar-grid-retro" style="display: none;">
				<th><label for="_default_calendar_hide_grid_event_time"><?php _e(
    	'Hide Event Time',
    	'google-calendar-events',
    ); ?></label></th>
				<td>
					<?php
     $hide_event_time = get_post_meta($post_id, '_default_calendar_hide_grid_event_time', true);

     simcal_print_field([
     	'type' => 'checkbox',
     	'name' => '_default_calendar_hide_grid_event_time',
     	'id' => '_default_calendar_hide_grid_event_time',
     	'tooltip' => __(
     		'Hide the time on each Retro grid event card. The event title stays visible.',
     		'google-calendar-events',
     	),
     	'value' => 'yes' == $hide_event_time ? 'yes' : 'no',
     ]);
     ?>
				</td>
			</tr>
			<tr class="simcal-panel-field simcal-default-calendar-grid simcal-default-calendar-responsive" style="display: none;">
				<th><label for="_default_calendar_grid_desktop_list_mobile"><?php esc_html_e(
    	'Switch to List View on Mobile',
    	'google-calendar-events',
    ); ?></label></th>
				<td>
					<?php
     $grid_desktop_list_mobile = get_post_meta($post_id, '_default_calendar_grid_desktop_list_mobile', true);

     simcal_print_field([
     	'type' => 'checkbox',
     	'name' => '_default_calendar_grid_desktop_list_mobile',
     	'id' => '_default_calendar_grid_desktop_list_mobile',
     	'tooltip' => __(
     		'Show the calendar grid on desktop and a list view on mobile (screens narrower than 768px).',
     		'google-calendar-events',
     	),
     	'value' => 'yes' == $grid_desktop_list_mobile ? 'yes' : 'no',
     ]);
     ?>
				</td>
			</tr>
			<tr class="simcal-panel-field simcal-default-calendar-list" style="display: none;">
				<th><label for="_default_calendar_list_grouped_span"><?php esc_html_e('Span', 'google-calendar-events'); ?></label></th>
				<td>
					<?php
     $list_span = max(absint(get_post_meta($post_id, '_default_calendar_list_range_span', true)), 1);

     simcal_print_field([
     	'type' => 'standard',
     	'subtype' => 'number',
     	'name' => '_default_calendar_list_range_span',
     	'id' => '_default_calendar_list_range_span',
     	'class' => ['simcal-field-tiny', 'simcal-field-inline'],
     	'value' => strval($list_span),
     	'attributes' => [
     		'min' => '1',
     	],
     ]);

     $list_type = get_post_meta($post_id, '_default_calendar_list_range_type', true);

     simcal_print_field([
     	'type' => 'select',
     	'name' => '_default_calendar_list_range_type',
     	'id' => '_default_calendar_list_range_type',
     	'tooltip' => __('Range of events to show on each calendar page.', 'google-calendar-events'),
     	'class' => ['simcal-field-inline'],
     	'value' => $list_type,
     	'options' => [
     		'monthly' => __('Month(s)', 'google-calendar-events'),
     		'weekly' => __('Week(s)', 'google-calendar-events'),
     		'daily' => __('Day(s)', 'google-calendar-events'),
     		'events' => __('Event(s)', 'google-calendar-events'),
     	],
     ]);
     ?>
				</td>
			</tr>
			<tr class="simcal-panel-field simcal-default-calendar-list simcal-default-calendar-list-header-row" style="display: none;">
				<th><label for="_default_calendar_list_header"><?php esc_html_e(
    	'Hide Header',
    	'google-calendar-events',
    ); ?></label></th>
				<td>
					<?php
     $header = get_post_meta($post_id, '_default_calendar_list_header', true);

     simcal_print_field([
     	'type' => 'checkbox',
     	'name' => '_default_calendar_list_header',
     	'id' => '_default_calendar_list_header',
     	'tooltip' => __('You can use this to hide the month header for this calendar.', 'google-calendar-events'),
     	'value' => 'yes' == $header ? 'yes' : 'no',
     ]);
     ?>
				</td>
			</tr>
			<tr class="simcal-panel-field simcal-default-calendar-list" style="display: none;">
				<th><label for="_default_calendar_compact_list"><?php esc_html_e(
    	'Compact List',
    	'google-calendar-events',
    ); ?></label></th>
				<td>
					<?php
     $compact = get_post_meta($post_id, '_default_calendar_compact_list', true);

     simcal_print_field([
     	'type' => 'checkbox',
     	'name' => '_default_calendar_compact_list',
     	'id' => '_default_calendar_compact_list',
     	'tooltip' => __(
     		'Make an events list more compact by grouping together events from different days in a single list.',
     		'google-calendar-events',
     	),
     	'value' => 'yes' == $compact ? 'yes' : 'no',
     ]);
     ?>
				</td>
			</tr>
			<tr class="simcal-panel-field simcal-default-calendar-grid simcal-default-calendar-list"  style="display: none;">
				<th><label for="_default_calendar_limit_visible_events"><?php esc_html_e(
    	'Limit Visible Events',
    	'google-calendar-events',
    ); ?></label></th>
				<td>
					<?php
     $limit = get_post_meta($post_id, '_default_calendar_limit_visible_events', true);

     simcal_print_field([
     	'type' => 'checkbox',
     	'name' => '_default_calendar_limit_visible_events',
     	'id' => '_default_calendar_limit_visible_events',
     	'value' => 'yes' == $limit ? 'yes' : 'no',
     	'class' => ['simcal-field-show-next'],
     	'attributes' => [
     		'data-show-next-if-value' => 'yes',
     	],
     ]);

     $visible_events = absint(get_post_meta($post_id, '_default_calendar_visible_events', true));
     $visible_events = $visible_events > 0 ? $visible_events : 3;

     simcal_print_field([
     	'type' => 'standard',
     	'subtype' => 'number',
     	'name' => '_default_calendar_visible_events',
     	'id' => '_default_calendar_visible_events',
     	'tooltip' => __(
     		'Limit the number of initial visible events on each day to a set maximum.',
     		'google-calendar-events',
     	),
     	'class' => ['simcal-field-tiny'],
     	'value' => $visible_events,
     	'attributes' => [
     		'min' => '1',
     	],
     ]);
     ?>
				</td>
			</tr>
			<tr class="simcal-panel-field simcal-default-calendar-grid simcal-default-calendar-list" style="display: none;">
				<th><label for="_default_calendar_event_bubbles_action"><?php esc_html_e(
    	'Expand Multi-day Events',
    	'google-calendar-events',
    ); ?></label></th>
				<td>
					<?php
     $post_meta = get_post_meta($post_id);

     if (!is_array($post_meta) && !empty($post_meta)) {
     	$multi_day_value = 'current_day_only';
     } else {
     	$multi_day_value = get_post_meta($post_id, '_default_calendar_expand_multi_day_events', true);
     }

     simcal_print_field([
     	'type' => 'select',
     	'name' => '_default_calendar_expand_multi_day_events',
     	'id' => '_default_calendar_expand_multi_day_events',
     	'tooltip' => __(
     		'For events spanning multiple days, you can display them on each day of the event, only on the first day of the event, or on all days of the event, but only up to the current day. Third option applies to list views only.',
     		'google-calendar-events',
     	),
     	'value' => $multi_day_value,
     	'options' => [
     		'yes' => __('Yes, display on all days of event', 'google-calendar-events'),
     		'no' => __('No, display only on first day of event', 'google-calendar-events'),
     		'current_day_only' => __(
     			'No, display on all days of event up to current day (list view only)',
     			'google-calendar-events',
     		),
     	],
     	'default' => 'yes',
     ]);
     ?>
				</td>
			</tr>
			</tbody>
			<?php
   // TODO Defaults repeated here and in process_meta(). Need to consolidate at some point.
   $settings = get_option('simple-calendar_settings_calendars');
   $default_theme = isset($settings['default-calendar']['theme']) ? $settings['default-calendar']['theme'] : 'light';
   $default_today_color = isset($settings['default-calendar']['today_color'])
   	? $settings['default-calendar']['today_color']
   	: '#1e73be';
   $default_days_events_color = isset($settings['default-calendar']['days_events_color'])
   	? $settings['default-calendar']['days_events_color']
   	: '#000000';
   ?>
			<tbody class="simcal-panel-section">
			<tr class="simcal-panel-field simcal-default-calendar-grid simcal-default-calendar-list" style="display: none;">
				<th><label for="_default_calendar_style_theme"><?php esc_html_e('Theme', 'google-calendar-events'); ?></label></th>
				<td>
					<?php
     $saved = get_post_meta($post_id, '_default_calendar_style_theme', true);
     $value = !$saved ? $default_theme : $saved;

     simcal_print_field([
     	'type' => 'select',
     	'name' => '_default_calendar_style_theme',
     	'id' => '_default_calendar_style_theme',
     	'value' => $value,
     	'tooltip' => __('Choose a calendar theme to match your site theme.', 'google-calendar-events'),
     	'options' => [
     		'light' => __('Light', 'google-calendar-events'),
     		'dark' => __('Dark', 'google-calendar-events'),
     	],
     ]);
     ?>
				</td>
			</tr>
			<tr class="simcal-panel-field simcal-default-calendar-grid simcal-default-calendar-list" style="display: none;">
				<th><label for="_default_calendar_style_today"><?php esc_html_e('Today', 'google-calendar-events'); ?></label></th>
				<td>
					<?php
     $saved = get_post_meta($post_id, '_default_calendar_style_today', true);
     $value = !$saved ? $default_today_color : $saved;

     simcal_print_field([
     	'type' => 'standard',
     	'subtype' => 'color-picker',
     	'name' => '_default_calendar_style_today',
     	'id' => '_default_calendar_style_today',
     	'value' => $value,
     	'tooltip' => __(
     		"This option will set the background color for today's date. It will change the day number background and the border around the current day.",
     		'google-calendar-events',
     	),
     ]);
     ?>
				</td>
			</tr>
			<tr class="simcal-panel-field simcal-default-calendar-grid simcal-default-calendar-list" style="display: none;">
				<th><label for="_default_calendar_style_days_events"><?php esc_html_e(
    	'Days with Events',
    	'google-calendar-events',
    ); ?></label></th>
				<td>
					<?php
     $saved = get_post_meta($post_id, '_default_calendar_style_days_events', true);
     $value = !$saved ? $default_days_events_color : $saved;

     simcal_print_field([
     	'type' => 'standard',
     	'subtype' => 'color-picker',
     	'name' => '_default_calendar_style_days_events',
     	'id' => '_default_calendar_style_days_events',
     	'value' => $value,
     	'tooltip' => __(
     		'This setting will modify the day number background for any days that have events on them.',
     		'google-calendar-events',
     	),
     ]);
     ?>
				</td>
			</tr>

			</tbody>
			<?php  ?>
		</table>
		<?php
	}

	/**
	 * Process meta fields.
	 *
	 * @since 3.0.0
	 *
	 * @param int $post_id
	 */
	public function process_meta($post_id)
	{
		// Theme.
		$theme = isset($_POST['_default_calendar_style_theme'])
			? sanitize_key($_POST['_default_calendar_style_theme'])
			: 'light';
		update_post_meta($post_id, '_default_calendar_style_theme', $theme);

		// Today color.
		$today_color = isset($_POST['_default_calendar_style_today'])
			? sanitize_text_field($_POST['_default_calendar_style_today'])
			: '#1e73be';
		update_post_meta($post_id, '_default_calendar_style_today', $today_color);

		// Days with events color.
		$days_events_color = isset($_POST['_default_calendar_style_days_events'])
			? sanitize_text_field($_POST['_default_calendar_style_days_events'])
			: '#000000';
		update_post_meta($post_id, '_default_calendar_style_days_events', $days_events_color);

		// List range span.
		$span = isset($_POST['_default_calendar_list_range_span'])
			? max(absint($_POST['_default_calendar_list_range_span']), 1)
			: 1;
		update_post_meta($post_id, '_default_calendar_list_range_span', $span);

		// List range type.
		$group = isset($_POST['_default_calendar_list_range_type'])
			? sanitize_key($_POST['_default_calendar_list_range_type'])
			: 'monthly';
		update_post_meta($post_id, '_default_calendar_list_range_type', $group);

		// Hide header.
		$header = isset($_POST['_default_calendar_list_header']) ? 'yes' : 'no';
		update_post_meta($post_id, '_default_calendar_list_header', $header);

		// Compact list.
		$compact = isset($_POST['_default_calendar_compact_list']) ? 'yes' : 'no';
		update_post_meta($post_id, '_default_calendar_compact_list', $compact);

		// Limit number of initially visible daily events.
		$limit = isset($_POST['_default_calendar_limit_visible_events']) ? 'yes' : 'no';
		update_post_meta($post_id, '_default_calendar_limit_visible_events', $limit);
		$number = isset($_POST['_default_calendar_visible_events'])
			? absint($_POST['_default_calendar_visible_events'])
			: 3;
		update_post_meta($post_id, '_default_calendar_visible_events', $number);

		// Grid event bubbles action.
		$bubbles = isset($_POST['_default_calendar_event_bubble_trigger'])
			? esc_attr($_POST['_default_calendar_event_bubble_trigger'])
			: 'hover';
		update_post_meta($post_id, '_default_calendar_event_bubble_trigger', $bubbles);

		// Trim event titles characters length.
		$trim = isset($_POST['_default_calendar_trim_titles']) ? 'yes' : 'no';
		update_post_meta($post_id, '_default_calendar_trim_titles', $trim);
		$chars = isset($_POST['_default_calendar_trim_titles_chars'])
			? max(absint($_POST['_default_calendar_trim_titles_chars']), 1)
			: 20;
		update_post_meta($post_id, '_default_calendar_trim_titles_chars', $chars);

		// Hide the time on Grid Retro event cards.
		$hide_event_time = isset($_POST['_default_calendar_hide_grid_event_time']) ? 'yes' : 'no';
		update_post_meta($post_id, '_default_calendar_hide_grid_event_time', $hide_event_time);

		// Retro header background: on or off, and the color to use.
		$header_bg = isset($_POST['_default_calendar_retro_header_bg']) ? 'yes' : 'no';
		update_post_meta($post_id, '_default_calendar_retro_header_bg', $header_bg);
		$header_bg_color = isset($_POST['_default_calendar_retro_header_bg_color'])
			? sanitize_hex_color(wp_unslash($_POST['_default_calendar_retro_header_bg_color']))
			: '';
		update_post_meta(
			$post_id,
			'_default_calendar_retro_header_bg_color',
			$header_bg_color ? $header_bg_color : \SimpleCalendar\Calendars\Default_Calendar::RETRO_HEADER_BG_DEFAULT,
		);

		// Grid on desktop, list on mobile.
		$responsive = isset($_POST['_default_calendar_grid_desktop_list_mobile']) ? 'yes' : 'no';
		update_post_meta($post_id, '_default_calendar_grid_desktop_list_mobile', $responsive);

		// Expand multiple day events on each day.
		$multi_day =
			isset($_POST['_default_calendar_expand_multi_day_events']) &&
			!empty($_POST['_default_calendar_expand_multi_day_events'])
				? sanitize_key($_POST['_default_calendar_expand_multi_day_events'])
				: 'yes';
		update_post_meta($post_id, '_default_calendar_expand_multi_day_events', $multi_day);
	}
}
