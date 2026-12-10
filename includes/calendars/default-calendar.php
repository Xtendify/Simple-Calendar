<?php
/**
 * Default Calendar
 *
 * @package SimpleCalendar\Calendars
 */
namespace SimpleCalendar\Calendars;

use SimpleCalendar\plugin_deps\Carbon\Carbon;
use SimpleCalendar\Abstracts\Calendar;
use SimpleCalendar\Abstracts\Calendar_View;
use SimpleCalendar\Calendars\Admin\Default_Calendar_Admin;
use SimpleCalendar\Calendars\Views;
use SimpleCalendar\Events\Event;

if (!defined('ABSPATH')) {
	exit();
}

/**
 * Default Calendar.
 *
 * The default calendar view bundled with the plugin.
 *
 * @since 3.0.0
 */
class Default_Calendar extends Calendar
{
	/**
	 * Limit visibility of daily events.
	 *
	 * @access public
	 * @var int
	 */
	public $events_limit = -1;

	/**
	 * Trim characters event titles in grid.
	 *
	 * @access public
	 * @var int
	 */
	public $trim_titles = -1;

	/**
	 * Hide the time on Grid Retro event cards.
	 *
	 * @access public
	 * @var bool
	 */
	public $hide_grid_event_time = false;

	/**
	 * Event bubbles action trigger.
	 *
	 * @access public
	 * @var string
	 */
	public $event_bubble_trigger = 'click';

	/**
	 * Hide navigation buttons.
	 *
	 * @access public
	 * @var bool
	 */
	public $compact_list = false;

	/**
	 * Grouped list type.
	 *
	 * @access public
	 * @var string
	 */
	public $group_type = '';

	/**
	 * Grouped list span.
	 *
	 * @access public
	 * @var int
	 */
	public $group_span = 1;

	/**
	 * Skin theme.
	 *
	 * @access public
	 * @var string
	 */
	public $theme = 'light';

	/**
	 * Today color.
	 *
	 * @access public
	 * @var string
	 */
	public $today_color = '#FF0000';

	/**
	 * Days with events color.
	 *
	 * @access public
	 * @var string
	 */
	public $days_events_color = '#000000';

	/**
	 * Show grid on desktop and list on mobile.
	 *
	 * @access public
	 * @var bool
	 */
	public $grid_desktop_list_mobile = false;

	/**
	 * Whether multi-day events have already been expanded.
	 *
	 * @access private
	 * @var bool
	 */
	private $events_expanded = false;

	/**
	 * True while Dynamic is printing its Grid Retro / List Retro panes.
	 *
	 * Sibling views use this to place the icon switcher in their headers.
	 *
	 * @access public
	 * @var bool
	 */
	public $rendering_dynamic = false;

	/**
	 * Constructor.
	 *
	 * @since 3.0.0
	 *
	 * @param int|object|\WP_Post|Calendar $calendar
	 */
	public function __construct($calendar)
	{
		$this->type = 'default-calendar';
		$this->name = __('Default', 'google-calendar-events');
		$this->views = apply_filters('simcal_default_calendar_views', [
			'grid' => __('Grid Classic', 'google-calendar-events'),
			'grid-retro' => __('Grid Retro', 'google-calendar-events'),
			'list' => __('List Classic', 'google-calendar-events'),
			'list-retro' => __('List Retro', 'google-calendar-events'),
			'dynamic' => __('Dynamic', 'google-calendar-events'),
		]);

		parent::__construct($calendar);

		if (!is_null($this->post)) {
			$this->grid_desktop_list_mobile =
				'yes' === get_post_meta($this->id, '_default_calendar_grid_desktop_list_mobile', true);

			// An unrecognized view returns null. Do not fatal while resolving it.
			if ($this->view instanceof Calendar_View) {
				$this->set_properties($this->view->get_type());
			}

			$id = $this->id;
			$theme = $this->theme;

			add_filter(
				'simcal_calendar_class',
				function ($class, $post_id) use ($theme, $id) {
					if (in_array('default-calendar', $class) && $post_id === $id) {
						array_push($class, 'default-calendar-' . $theme);
					}

					return $class;
				},
				10,
				2,
			);
		}

		// Calendar settings handling.
		if (is_admin() && !defined('DOING_AJAX')) {
			$admin = new Default_Calendar_Admin();
			$this->settings = $admin->settings_fields();
		}
	}

	/**
	 * Output the calendar markup.
	 *
	 * When grid-desktop/list-mobile is enabled, both views are rendered as
	 * siblings and toggled via CSS at the mobile breakpoint. Only one view
	 * is visible at a time; JS defers initializing the hidden sibling.
	 *
	 * @since 4.2.0
	 *
	 * @param string $view The calendar view to display.
	 */
	public function html($view = '')
	{
		// Dynamic prints every switchable view plus a visitor control.
		if ('' === $view && $this->view instanceof Calendar_View && 'dynamic' === $this->view->get_type()) {
			$this->html_dynamic();
			return;
		}

		$requested = $view;
		$view = empty($view) ? $this->view : $this->get_view($view);

		$grid_type = $view instanceof Calendar_View ? $view->get_type() : '';
		$is_grid_family = 'grid' === $grid_type || 'grid-retro' === $grid_type;
		$load_grid_view_only = !$is_grid_family || !$this->grid_desktop_list_mobile || !empty($this->errors);
		if ($load_grid_view_only) {
			parent::html($requested);
			return;
		}

		echo '<div class="simcal-responsive-views">';

		do_action('simcal_calendar_html_before', $this->id);

		// Grid (desktop) — properties already set for grid in constructor.
		$this->render_view_shell($view, false, false);

		// Mobile list matches the selected grid family:
		// Grid Classic → List Classic, Grid Retro → List Retro.
		$list_slug = 'grid-retro' === $grid_type ? 'list-retro' : 'list';
		$this->set_properties($list_slug);
		$list_view = $this->get_view($list_slug);
		// Event tags resolve off $calendar->view. Point at the list sibling
		// while it renders, then restore the grid view.
		$saved_view = $this->view;
		$this->view = $list_view;
		$this->render_view_shell($list_view, false, false);
		$this->view = $saved_view;

		do_action('simcal_calendar_html_after', $this->id);

		$this->render_powered_by();
		$this->render_empty_events_notice();

		echo '</div>';
	}

	/**
	 * Views a visitor can switch between when the calendar view is Dynamic.
	 *
	 * @since 4.3.3
	 *
	 * @return string[]
	 */
	protected function dynamic_switch_views()
	{
		return ['grid-retro', 'list-retro'];
	}

	/**
	 * Output every switchable view and a control so visitors can change it.
	 *
	 * The calendar opens on Grid Retro. Hidden views stay in the page and are
	 * initialized when the visitor selects them. One shared icon switcher is
	 * pinned over the header so it does not jump under the cursor on change.
	 *
	 * @since 4.3.3
	 */
	protected function html_dynamic()
	{
		$slugs = $this->dynamic_switch_views();
		$default = 'grid-retro';

		if (!empty($this->errors) && current_user_can('manage_options')) {
			echo '<pre><code>';
			foreach ($this->errors as $error) {
				echo esc_html($error);
			}
			echo '</code></pre>';
		}

		// Theme is read while the panes are printed.
		$this->set_properties($default);
		$theme_class = 'dark' === $this->theme ? ' simcal-dynamic-views-dark' : '';

		echo '<div class="simcal-dynamic-views' .
			esc_attr($theme_class) .
			'" data-calendar-id="' .
			esc_attr($this->id) .
			'" data-default-view="' .
			esc_attr($default) .
			'">';

		$this->render_dynamic_switcher($default);

		do_action('simcal_calendar_html_before', $this->id);

		$saved_view = $this->view;
		$this->rendering_dynamic = true;
		foreach ($slugs as $slug) {
			$this->set_properties($slug);
			$child = $this->get_view($slug);
			if (!($child instanceof Calendar_View)) {
				continue;
			}

			// Event tags resolve off $calendar->view while that sibling renders.
			$this->view = $child;
			$active = $slug === $default;
			$panel_id = 'simcal-dynamic-panel-' . $this->id . '-' . $slug;
			echo '<div class="simcal-dynamic-pane' .
				($active ? ' is-active' : '') .
				'" id="' .
				esc_attr($panel_id) .
				'" role="tabpanel" data-view="' .
				esc_attr($slug) .
				'"' .
				($active ? '' : ' hidden') .
				'>';
			$this->render_view_shell($child, false, false);
			echo '</div>';
		}
		$this->rendering_dynamic = false;
		$this->view = $saved_view;

		do_action('simcal_calendar_html_after', $this->id);

		$this->render_powered_by();
		$this->render_empty_events_notice();

		echo '</div>';
	}

	/**
	 * Shared icon switcher for Dynamic: Grid and List, with hover tooltips.
	 *
	 * Printed once on the Dynamic wrapper and pinned in place by JS so a view
	 * change does not move the icons out from under the cursor.
	 *
	 * @since 4.3.3
	 *
	 * @param string $active_slug Currently selected view slug.
	 */
	public function render_dynamic_switcher($active_slug)
	{
		$slugs = $this->dynamic_switch_views();
		echo '<div class="simcal-dynamic-switcher" role="tablist" aria-label="' .
			esc_attr__('Calendar view', 'google-calendar-events') .
			'">';
		foreach ($slugs as $slug) {
			$tooltip = 'list-retro' === $slug ? __('List', 'google-calendar-events') : __('Grid', 'google-calendar-events');
			$icon = 'list-retro' === $slug ? Views\Retro_Event::icon_list() : Views\Retro_Event::icon_grid();
			$active = $slug === $active_slug;
			$tab_id = 'simcal-dynamic-tab-' . $this->id . '-' . $slug;
			$panel_id = 'simcal-dynamic-panel-' . $this->id . '-' . $slug;
			echo '<button type="button" class="simcal-dynamic-switch' .
				($active ? ' is-active' : '') .
				'" id="' .
				esc_attr($tab_id) .
				'" role="tab" aria-selected="' .
				($active ? 'true' : 'false') .
				'" aria-controls="' .
				esc_attr($panel_id) .
				'" data-view="' .
				esc_attr($slug) .
				'" title="' .
				esc_attr($tooltip) .
				'" aria-label="' .
				esc_attr($tooltip) .
				'">' .
				$icon .
				'</button>';
		}
		echo '</div>';
	}

	/**
	 * Set properties.
	 *
	 * @since  3.0.0
	 * @access protected
	 *
	 * @param  $view
	 */
	protected function set_properties($view)
	{
		// Set styles.
		if ('dark' == get_post_meta($this->id, '_default_calendar_style_theme', true)) {
			$this->theme = 'dark';
		}
		if ($today_color = get_post_meta($this->id, '_default_calendar_style_today', true)) {
			$this->today_color = esc_attr($today_color);
		}
		if ($day_events_color = get_post_meta($this->id, '_default_calendar_style_days_events', true)) {
			$this->days_events_color = esc_attr($day_events_color);
		}

		// Hide too many events.
		if ('yes' == get_post_meta($this->id, '_default_calendar_limit_visible_events', true)) {
			$this->events_limit = absint(get_post_meta($this->id, '_default_calendar_visible_events', true));
		}

		// List settings are needed for list views, dynamic view, and grid+list-on-mobile AJAX navigation.
		$is_dynamic = 'dynamic' === $view;
		$is_list_view = 'list' === $view || 'list-retro' === $view;
		$needs_list_props = $is_list_view || $this->grid_desktop_list_mobile || $is_dynamic;

		// Expand multiple day events (once only when dual-rendering).
		// current_day_only is list-view-only; do not expand during the grid pass.
		if (
			!$this->events_expanded &&
			('yes' == get_post_meta($this->id, '_default_calendar_expand_multi_day_events', true) ||
				($is_list_view &&
					'current_day_only' == get_post_meta($this->id, '_default_calendar_expand_multi_day_events', true)))
		) {
			$this->events = $this->expand_multiple_days_events();
			$this->events_expanded = true;
		}

		if ('grid' == $view || 'grid-retro' == $view || $is_dynamic) {
			// Use hover to open event bubbles. Click is the property default.
			if ('hover' == get_post_meta($this->id, '_default_calendar_event_bubble_trigger', true)) {
				$this->event_bubble_trigger = 'hover';
			}

			// Trim long event titles.
			if ('yes' == get_post_meta($this->id, '_default_calendar_trim_titles', true)) {
				$this->trim_titles = max(absint(get_post_meta($this->id, '_default_calendar_trim_titles_chars', true)), 1);
			}

			// Grid Retro cards print a time above the title. Classic grid cards do not.
			$this->hide_grid_event_time =
				('grid-retro' == $view || $is_dynamic) &&
				'yes' == get_post_meta($this->id, '_default_calendar_hide_grid_event_time', true);
		}

		if ($needs_list_props) {
			// List range (default monthly when unset — required for list prev/next timestamps).
			$list_type = get_post_meta($this->id, '_default_calendar_list_range_type', true);
			$this->group_type = $list_type ? esc_attr($list_type) : 'monthly';
			$this->group_span = max(absint(get_post_meta($this->id, '_default_calendar_list_range_span', true)), 1);

			// Make the list look more compact.
			if ('yes' == get_post_meta($this->id, '_default_calendar_compact_list', true)) {
				$this->compact_list = true;
			}
		}
	}

	/**
	 * Expand multiple day events.
	 *
	 * @since  3.0.0
	 * @access private
	 *
	 * @return array
	 */
	private function expand_multiple_days_events()
	{
		$old_events = $this->events;
		$new_events = [];

		if (!empty($old_events)) {
			foreach ($old_events as $events) {
				foreach ($events as $event) {
					if ($event instanceof Event) {
						if (false !== $event->multiple_days) {
							$days = $event->multiple_days;

							if ($days > 0) {
								for ($d = 1; $d <= $days; $d++) {
									$current_day_ts = $event->start + ($d * DAY_IN_SECONDS - 1);
									$new_events[intval($current_day_ts)][] = $event;
								}
							}
						}
					}
				}
			}
		}

		$events = $old_events + $new_events;
		ksort($events, SORT_NUMERIC);

		return $events;
	}

	/**
	 * Get a view.
	 *
	 * Returns one of this calendar's views.
	 *
	 * @since  3.0.0
	 *
	 * @param  string $view
	 *
	 * @return null|Calendar_View
	 */
	public function get_view($view = '')
	{
		// Saved identifiers are returned unchanged. A missing view stays Grid Classic.
		// New calendars preselect Grid Retro in the editor; that is written only on save.
		$view = !empty($view) ? $view : 'grid';

		do_action('simcal_calendar_get_view', $this->type, $view);

		if ('grid' == $view) {
			return new Views\Default_Calendar_Grid($this);
		} elseif ('list' == $view) {
			return new Views\Default_Calendar_List($this);
		} elseif ('grid-retro' == $view) {
			return new Views\Default_Calendar_Grid_Retro($this);
		} elseif ('list-retro' == $view) {
			return new Views\Default_Calendar_List_Retro($this);
		} elseif ('dynamic' == $view) {
			return new Views\Default_Calendar_Dynamic($this);
		}

		return null;
	}
}
