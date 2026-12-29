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
	 * True while Retro is printing its active pane.
	 *
	 * Pane views skip their own header while this is set. The shared toolbar
	 * prints that header once, with the switcher in the same row.
	 *
	 * @access public
	 * @var bool
	 */
	public $rendering_retro = false;

	/**
	 * Nav markup from the pane that was just rendered, for the shared toolbar.
	 *
	 * @access public
	 * @var string
	 */
	public $last_retro_nav = '';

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
			'grid' => __('Grid', 'google-calendar-events'),
			'list' => __('List', 'google-calendar-events'),
			'retro' => __('Retro (beta)', 'google-calendar-events'),
		]);

		parent::__construct($calendar);

		if (!is_null($this->post)) {
			$this->grid_desktop_list_mobile =
				'yes' === get_post_meta($this->id, '_default_calendar_grid_desktop_list_mobile', true);

			// An unrecognized view returns null. Do not fatal while resolving it.
			$view_type = $this->view instanceof Calendar_View ? $this->view->get_type() : '';
			$this->set_properties($view_type);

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
		// Retro prints the active pane plus a visitor control.
		if ('' === $view && $this->view instanceof Calendar_View && 'retro' === $this->view->get_type()) {
			$this->html_retro();
			return;
		}

		$requested = $view;
		$view = empty($view) ? $this->view : $this->get_view($view);

		$grid_type = $view instanceof Calendar_View ? $view->get_type() : '';
		$load_grid_view_only = 'grid' !== $grid_type || !$this->grid_desktop_list_mobile || !empty($this->errors);
		if ($load_grid_view_only) {
			parent::html($requested);
			return;
		}

		echo '<div class="simcal-responsive-views">';

		do_action('simcal_calendar_html_before', $this->id);

		// Grid (desktop) — properties already set for grid in constructor.
		$this->render_view_shell($view, false, false);

		$this->set_properties('list');
		$list_view = $this->get_view('list');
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
	 * Panes a visitor can switch between when the calendar view is Retro.
	 *
	 * Only the active pane is printed. The others load when the visitor asks
	 * for them, so adding a pane does not render every view on first load.
	 *
	 * @since 4.3.3
	 *
	 * @return string[]
	 */
	public static function retro_pane_slugs()
	{
		return array_keys(self::retro_switch_choices());
	}

	/**
	 * Dropdown choices for the Retro view switcher.
	 *
	 * A new pane is one entry here: slug, label, and icon. The slug must be a
	 * view this calendar can render.
	 *
	 * @since 4.3.5
	 *
	 * @return array<string, array{label: string, icon: string}>
	 */
	public static function retro_switch_choices()
	{
		return [
			'grid-retro' => [
				'label' => __('Grid View', 'google-calendar-events'),
				'icon' => Views\Retro_Event::icon_grid(),
			],
			'list-retro' => [
				'label' => __('List View', 'google-calendar-events'),
				'icon' => Views\Retro_Event::icon_list(),
			],
		];
	}

	/**
	 * Pane to print for this visitor.
	 *
	 * Grid unless their browser stored a later choice for this calendar.
	 *
	 * @since 4.3.5
	 *
	 * @param int $calendar_id
	 * @return string
	 */
	public static function retro_requested_pane($calendar_id)
	{
		$allowed = self::retro_pane_slugs();
		$default = $allowed[0];
		$calendar_id = absint($calendar_id);
		if (!$calendar_id || !isset($_COOKIE['simcal_retro_view_' . $calendar_id])) {
			return $default;
		}

		$slug = sanitize_key(wp_unslash($_COOKIE['simcal_retro_view_' . $calendar_id]));

		return in_array($slug, $allowed, true) ? $slug : $default;
	}

	/**
	 * Header background color used when the Retro option is first checked.
	 *
	 * @since 4.3.5
	 */
	const RETRO_HEADER_BG_DEFAULT = '#dfdfdf';

	/**
	 * Background color for the Retro header, or an empty string when it is off.
	 *
	 * @since 4.3.5
	 *
	 * @return string Hex color such as #dfdfdf.
	 */
	public function retro_header_background()
	{
		if ('yes' !== get_post_meta($this->id, '_default_calendar_retro_header_bg', true)) {
			return '';
		}

		$color = sanitize_hex_color((string) get_post_meta($this->id, '_default_calendar_retro_header_bg_color', true));

		return $color ? $color : self::RETRO_HEADER_BG_DEFAULT;
	}

	/**
	 * Start the next Retro pane on a given month.
	 *
	 * Left alone when that is already the start month, so a list range that
	 * begins mid-month (today, this week) keeps its configured first day.
	 *
	 * @since 4.3.5
	 *
	 * @param int $year
	 * @param int $month 1-12.
	 */
	public function retro_start_at_month($year, $month)
	{
		$year = absint($year);
		$month = absint($month);
		if (!$year || !checkdate($month, 1, $year)) {
			return;
		}

		$start = Carbon::createFromTimestamp($this->start, $this->timezone);
		if ((int) $start->year === $year && (int) $start->month === $month) {
			return;
		}

		$this->start = Carbon::create($year, $month, 1, 0, 0, 0, $this->timezone)->getTimestamp();
	}

	/**
	 * Markup for one Retro pane.
	 *
	 * @since 4.3.5
	 *
	 * @param string $slug
	 * @return string
	 */
	public function render_retro_pane($slug)
	{
		$this->last_retro_nav = '';
		$slug = sanitize_key($slug);
		if (!in_array($slug, self::retro_pane_slugs(), true)) {
			return '';
		}

		$this->set_properties($slug);
		$child = $this->get_view($slug);
		if (!($child instanceof Calendar_View)) {
			return '';
		}

		// Event tags resolve off $calendar->view while this pane renders.
		$saved_view = $this->view;
		$this->view = $child;
		$this->rendering_retro = true;

		ob_start();
		$panel_id = 'simcal-retro-panel-' . $this->id . '-' . $slug;
		echo '<div class="simcal-retro-pane is-active" id="' .
			esc_attr($panel_id) .
			'" data-view="' .
			esc_attr($slug) .
			'">';
		// The calendar shell stays on the page. Only this pane is swapped.
		$child->html();
		echo '</div>';
		$html = ob_get_clean();

		if (isset($child->retro_nav_markup)) {
			$this->last_retro_nav = (string) $child->retro_nav_markup;
		}

		$this->rendering_retro = false;
		$this->view = $saved_view;

		return is_string($html) ? $html : '';
	}

	/**
	 * Stylesheet URLs for one pane, so a later switch can load only that view.
	 *
	 * @since 4.3.5
	 *
	 * @param string $slug
	 * @return array<int, array{handle: string, href: string}>
	 */
	public function retro_pane_style_tags($slug)
	{
		$child = $this->get_view(sanitize_key($slug));
		if (!($child instanceof Calendar_View)) {
			return [];
		}

		$tags = [];
		foreach ($child->styles() as $handle => $style) {
			if (!is_array($style) || empty($style['src'])) {
				continue;
			}
			$ver = !empty($style['ver']) ? $style['ver'] : SIMPLE_CALENDAR_VERSION;
			$tags[] = [
				'handle' => (string) $handle,
				'href' => add_query_arg('ver', rawurlencode((string) $ver), $style['src']),
			];
		}

		return $tags;
	}

	/**
	 * Output the active Retro pane and one header that can switch it.
	 *
	 * The header and the switcher are the same bar for every pane. Other panes
	 * are not in the page yet.
	 *
	 * @since 4.3.3
	 */
	protected function html_retro()
	{
		$active = self::retro_requested_pane($this->id);

		if (!empty($this->errors) && current_user_can('manage_options')) {
			echo '<pre><code>';
			foreach ($this->errors as $error) {
				echo esc_html($error);
			}
			echo '</code></pre>';
		}

		// Theme is read while the pane is printed. The pane also fills last_retro_nav.
		$this->set_properties($active);
		$pane = $this->render_retro_pane($active);
		$theme_class = 'dark' === $this->theme ? ' simcal-retro-views-dark' : '';

		echo '<div class="simcal-retro-views' .
			esc_attr($theme_class) .
			'" data-calendar-id="' .
			esc_attr($this->id) .
			'" data-default-view="' .
			esc_attr($active) .
			'">';

		$this->retro_calendar_shell_open($active);

		Views\Retro_Toolbar::render($this, $active, $this->last_retro_nav);

		do_action('simcal_calendar_html_before', $this->id);

		echo $pane; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

		do_action('simcal_calendar_html_after', $this->id);

		echo '</div>';

		$this->render_powered_by();
		$this->render_empty_events_notice();

		echo '</div>';
	}

	/**
	 * Open the one calendar element both Retro panes render inside.
	 *
	 * The header stays in this element. Switching views replaces the pane and
	 * the view class, not this element.
	 *
	 * @since 4.3.5
	 *
	 * @param string $slug Active pane slug.
	 */
	protected function retro_calendar_shell_open($slug)
	{
		$child = $this->get_view($slug);
		$view_class = 'default-calendar-' . sanitize_html_class($slug);
		if ($child instanceof Calendar_View) {
			$view_name = implode('-', array_map('lcfirst', explode('_', strtolower(get_class($child)))));
			$view_class = substr($view_name, strrpos($view_name, '\\') + 1);
		}

		$calendar_class = trim(
			implode(
				' simcal-',
				apply_filters('simcal_calendar_class', ['simcal-calendar', $this->type, $view_class], $this->id),
			),
		);

		echo '<div class="' .
			esc_attr($calendar_class) .
			'" data-calendar-id="' .
			esc_attr($this->id) .
			'" data-timezone="' .
			esc_attr($this->timezone) .
			'" data-offset="' .
			esc_attr($this->offset) .
			'" data-week-start="' .
			esc_attr($this->week_starts) .
			'" data-calendar-start="' .
			esc_attr($this->start) .
			'" data-calendar-end="' .
			esc_attr($this->end) .
			'" data-events-first="' .
			esc_attr($this->earliest_event) .
			'" data-events-last="' .
			esc_attr($this->latest_event) .
			'">';
	}

	/**
	 * Dropdown that switches the Retro pane. Each choice is an icon plus a label.
	 *
	 * Printed once, inside the shared header, so it stays in that row.
	 *
	 * @since 4.3.3
	 *
	 * @param string $active_slug Currently selected view slug.
	 */
	public function render_retro_switcher($active_slug)
	{
		$choices = self::retro_switch_choices();
		if (!isset($choices[$active_slug])) {
			$active_slug = (string) key($choices);
		}
		$active = $choices[$active_slug];
		$list_id = 'simcal-retro-switch-list-' . $this->id;

		echo '<div class="simcal-retro-switcher">';
		echo '<button type="button" class="simcal-retro-switch-toggle" aria-haspopup="listbox" aria-expanded="false" aria-controls="' .
			esc_attr($list_id) .
			'">';
		echo '<span class="simcal-retro-switch-current">' . $active['icon'];
		echo '<span class="simcal-retro-switch-label">' . esc_html($active['label']) . '</span></span>';
		echo '<svg class="simcal-retro-switch-chevron" viewBox="0 0 16 16" width="14" height="14" aria-hidden="true" focusable="false"><path d="M4 6l4 4 4-4" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"></path></svg>';
		echo '</button>';
		echo '<ul class="simcal-retro-switch-menu" id="' . esc_attr($list_id) . '" role="listbox" hidden>';
		foreach ($choices as $slug => $choice) {
			$selected = $slug === $active_slug;
			echo '<li role="none">';
			echo '<button type="button" class="simcal-retro-switch' .
				($selected ? ' is-active' : '') .
				'" role="option" data-view="' .
				esc_attr($slug) .
				'" aria-selected="' .
				($selected ? 'true' : 'false') .
				'">' .
				$choice['icon'] .
				'<span class="simcal-retro-switch-label">' .
				esc_html($choice['label']) .
				'</span></button>';
			echo '</li>';
		}
		echo '</ul>';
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

		// List settings are needed for list views, retro view, and grid+list-on-mobile AJAX navigation.
		$is_retro = 'retro' === $view;
		$is_list_view = 'list' === $view || 'list-retro' === $view;
		$needs_list_props = $is_list_view || $this->grid_desktop_list_mobile || $is_retro;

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

		if ('grid' == $view || 'grid-retro' == $view || $is_retro) {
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
				('grid-retro' == $view || $is_retro) &&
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
		// A missing view stays Grid. New calendars preselect Retro in the editor.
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
		} elseif ('retro' == $view) {
			return new Views\Default_Calendar_Retro($this);
		}

		return null;
	}
}
