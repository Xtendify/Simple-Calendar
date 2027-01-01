<?php
/**
 * Calendar
 *
 * @package SimpleCalendar/Calendars
 */
namespace SimpleCalendar\Abstracts;

use SimpleCalendar\plugin_deps\Carbon\Carbon;
use SimpleCalendar\Events\Event;
use SimpleCalendar\Events\Event_Builder;
use SimpleCalendar\Events\Event_Schema;
use SimpleCalendar\Events\Events;

if (!defined('ABSPATH')) {
	exit();
}

/**
 * The Calendar.
 *
 * Displays events from events feed.
 */
abstract class Calendar
{
	/**
	 * Calendar Id.
	 *
	 * @access public
	 * @var int
	 */
	public $id = 0;

	/**
	 * Calendar post object.
	 *
	 * @access public
	 * @var \WP_Post
	 */
	public $post = null;

	/**
	 * Calendar Type.
	 *
	 * @access public
	 * @var string
	 */
	public $type = '';

	/**
	 * Calendar Name.
	 *
	 * @access public
	 * @var string
	 */
	public $name = '';

	/**
	 * Feed type.
	 *
	 * @access public
	 * @var string
	 */
	public $feed = '';

	/**
	 * Calendar start.
	 *
	 * @access public
	 * @var int
	 */
	public $start = 0;

	/**
	 * Calendar end.
	 *
	 * @access public
	 * @var int
	 */
	public $end = 0;

	/**
	 * Static calendar.
	 *
	 * @access public
	 * @var bool
	 */
	public $static = false;

	/**
	 * Today.
	 *
	 * @access public
	 * @var int
	 */
	public $today = 0;

	/**
	 * Time now.
	 *
	 * @access public
	 * @var int
	 */
	public $now = 0;

	/**
	 * Timezone offset.
	 *
	 * @access public
	 * @var int
	 */
	public $offset = 0;

	/**
	 * Timezone
	 *
	 * @access public
	 * @var string
	 */
	public $timezone = 'UTC';

	/**
	 * Site timezone.
	 *
	 * @access public
	 * @var string
	 */
	public $site_timezone = 'UTC';

	/**
	 * Date format.
	 *
	 * @access public
	 * @var string
	 */
	public $date_format = '';

	/**
	 * Time format.
	 *
	 * @access public
	 * @var string
	 */
	public $time_format = '';

	/**
	 * Date-time separator.
	 *
	 * @access public
	 * @var string
	 */
	public $datetime_separator = '@';

	/**
	 * First day of the week.
	 *
	 * @access public
	 * @var int
	 */
	public $week_starts = 0;

	/**
	 * Events to display.
	 *
	 * @access public
	 * @var array
	 */
	public $events = [];

	/**
	 * Errors.
	 *
	 * @access public
	 * @var array
	 */
	protected $errors = [];

	/**
	 * Whether the feed reported errors.
	 *
	 * @since 4.3.6
	 *
	 * @return bool
	 */
	public function has_errors()
	{
		return !empty($this->errors);
	}

	/**
	 * Whether the feed is still being fetched by another request.
	 *
	 * @since 4.3.6
	 *
	 * @var bool
	 */
	protected $fetch_pending = false;

	/**
	 * Whether events are missing because another request is still fetching the feed.
	 *
	 * @since 4.3.6
	 *
	 * @return bool
	 */
	public function is_fetch_pending()
	{
		return $this->fetch_pending;
	}

	/**
	 * Notice for a forced refresh that left the saved feed in place.
	 *
	 * @since 4.3.4
	 *
	 * @var string
	 */
	protected $cache_refresh_notice = '';

	/**
	 * Earliest event.
	 *
	 * @access public
	 * @var int
	 */
	public $earliest_event = 0;

	/**
	 * Latest event.
	 *
	 * @access public
	 * @var int
	 */
	public $latest_event = 0;

	/**
	 * Event builder content.
	 *
	 * @access public
	 * @var string
	 */
	public $events_template = '';

	/**
	 * Calendar Views.
	 *
	 * The calendar available views.
	 *
	 * @access public
	 * @var array
	 */
	public $views = [];

	/**
	 * Calendar View.
	 *
	 * The current view.
	 *
	 * @access public
	 * @var Calendar_View
	 */
	public $view = null;

	/**
	 * Calendar settings.
	 *
	 * @access protected
	 * @var array
	 */
	protected $settings = [];

	/**
	 * Constructor.
	 *
	 * @since 3.0.0
	 *
	 * @param int|object|\WP_Post|Calendar $calendar
	 * @param string $view
	 */
	public function __construct($calendar, $view = '')
	{
		// Set the post object.
		$this->set_post_object($calendar);

		if (!is_null($this->post)) {
			// Set calendar type and events source.
			$this->set_taxonomies();

			// Set calendar default datetime properties.
			$this->set_timezone();
			$this->set_start_of_week();
			$this->set_static();

			// Set calendar start.
			$this->set_start();

			// Set the events template.
			$this->set_events_template();

			// Get events source data.
			$feed = simcal_get_feed($this);
			if ($feed instanceof Feed) {
				if (is_string($feed->cache_refresh_notice) && '' !== $feed->cache_refresh_notice) {
					$this->cache_refresh_notice = $feed->cache_refresh_notice;
				}

				$this->fetch_pending = (bool) $feed->fetch_pending;

				if (!empty($feed->events)) {
					if (is_array($feed->events)) {
						$this->set_events($feed->events);
						if ('use_calendar' == get_post_meta($this->id, '_feed_timezone_setting', true)) {
							$this->timezone = $feed->timezone;
							$this->set_start();
						}
					} elseif (is_string($feed->events)) {
						$this->errors[] = $feed->events;
					}
				}
			}

			// Set general purpose timestamps.
			$now = Carbon::now($this->timezone);
			$this->now = $now->getTimestamp();
			$this->today = $now->startOfDay()->getTimestamp();
			$this->offset = $now->getOffset();

			// Set date time formatting.
			$this->set_date_format();
			$this->set_time_format();
			$this->set_datetime_separator();

			// Set earliest and latest event timestamps.
			if ($this->events && is_array($this->events)) {
				$start_event = current($this->events);
				$start_event_item = !empty($start_event[0]->start) ? $start_event[0]->start : 0;
				$this->earliest_event = intval($start_event_item);

				$last_event = current(array_slice($this->events, -1, 1, true));
				$last_event_item = !empty($last_event[0]->end) ? $last_event[0]->end : 0;
				$this->latest_event = intval($last_event_item);
			}

			// Set calendar end.
			$this->set_end();

			// Set view.
			if (!$view) {
				$calendar_view = get_post_meta($this->id, '_calendar_view', true);
				$calendar_view = isset($calendar_view[$this->type]) ? $calendar_view[$this->type] : '';

				$view = esc_attr($calendar_view);
			}
		}

		// Get view.
		$this->view = $this->get_view($view);
	}

	/**
	 * Overloading __isset function with post meta.
	 *
	 * @since  3.0.0
	 *
	 * @param  mixed $key Post meta key.
	 *
	 * @return bool
	 */
	public function __isset($key)
	{
		return metadata_exists('post', $this->id, '_' . $key);
	}

	/**
	 * Overloading __get function with post meta.
	 *
	 * @since  3.0.0
	 *
	 * @param  string $key Post meta key.
	 *
	 * @return mixed
	 */
	public function __get($key)
	{
		$value = get_post_meta($this->id, '_' . $key, true);
		if (!empty($value)) {
			$this->$key = $value;
		}
		return $value;
	}

	/**
	 * Set post object and id.
	 *
	 * @since 3.0.0
	 *
	 * @param int|object|\WP_Post|Calendar $calendar
	 */
	public function set_post_object($calendar)
	{
		if (is_numeric($calendar)) {
			$this->id = absint($calendar);
			$this->post = get_post($this->id);
		} elseif ($calendar instanceof Calendar) {
			$this->id = absint($calendar->id);
			$this->post = $calendar->post;
		} elseif ($calendar instanceof \WP_Post) {
			$this->id = absint($calendar->ID);
			$this->post = $calendar;
		} elseif (isset($calendar->id) && isset($calendar->post)) {
			$this->id = $calendar->id;
			$this->post = $calendar->post;
		}
	}

	/**
	 * Return the calendar title.
	 *
	 * @since  3.0.0
	 *
	 * @return string
	 */
	public function get_title()
	{
		$title = isset($this->post->post_title) ? $this->post->post_title : '';
		return apply_filters('simcal_calendar_title', $title);
	}

	/**
	 * Get the calendar post data.
	 *
	 * @since  3.0.0
	 *
	 * @return \WP_Post
	 */
	public function get_post_data()
	{
		return $this->post;
	}

	/**
	 * Set taxonomies.
	 *
	 * @since 3.0.0
	 * @access protected
	 */
	protected function set_taxonomies()
	{
		// Set calendar type.
		if ($type = wp_get_object_terms($this->id, 'calendar_type')) {
			$this->type = sanitize_title(current($type)->name);
		} else {
			$this->type = apply_filters('simcal_calendar_default_type', 'default-calendar');
		}
		// Set feed type.
		if ($feed_type = wp_get_object_terms($this->id, 'calendar_feed')) {
			$this->feed = sanitize_title(current($feed_type)->name);
		} else {
			$this->feed = apply_filters('simcal_calendar_default_feed', 'google');
		}
	}

	/**
	 * Get events.
	 *
	 * @since  3.0.0
	 *
	 * @return Events
	 */
	public function get_events()
	{
		return new Events($this->events, $this->timezone);
	}

	/**
	 * Set events.
	 *
	 * @since 3.0.0
	 *
	 * @param array $array
	 */
	public function set_events(array $array)
	{
		$events = [];

		if (!empty($array)) {
			foreach ($array as $tz => $e) {
				foreach ($e as $event) {
					$events[$tz][] = $event instanceof Event ? $event : new Event($event);
				}
			}
		}

		// Sort by end date so that navigation buttons are displayed
		// correctly for events spanning multiple days.
		uasort($events, function ($a, $b) {
			return $a[0]->end - $b[0]->end;
		});

		$this->events = $events;
	}

	/**
	 * Get the event builder template.
	 *
	 * @since  3.0.0
	 *
	 * @param  string $template
	 *
	 * @return string
	 */
	public function set_events_template($template = '')
	{
		if (empty($template)) {
			$template = isset($this->post->post_content) ? $this->post->post_content : '';
		}

		$template = simcal_normalize_event_template($template);

		// TODO: Removed wpautop() call.

		$event_formatting = get_post_meta($this->id, '_event_formatting', true);

		switch ($event_formatting) {
			case 'none':
				$this->events_template = wp_kses_post(trim($template));
				break;
			case 'no_linebreaks':
				$this->events_template = wpautop(wp_kses_post(trim($template)), false);
				break;
			default:
				$this->events_template = wpautop(wp_kses_post(trim($template)), true);
		}

		//$this->events_template =  wpautop( wp_kses_post( trim( $template ) ), true );
	}

	/**
	 * Set the timezone.
	 *
	 * @since 3.0.0
	 *
	 * @param string $tz Timezone.
	 */
	public function set_timezone($tz = '')
	{
		$site_tz = esc_attr(simcal_get_wp_timezone());

		if ($this->feed === 'grouped-calendars') {
			$this->timezone = $site_tz;
			return;
		}

		if (empty($tz)) {
			$timezone_setting = get_post_meta($this->id, '_feed_timezone_setting', true);

			if ('use_site' == $timezone_setting) {
				$tz = $site_tz;
			} elseif ('use_custom' == $timezone_setting) {
				$custom_timezone = esc_attr(get_post_meta($this->id, '_feed_timezone', true));
				// One may be using a non standard timezone in GMT (UTC) offset format.
				if (strpos($custom_timezone, 'UTC+') === 0 || strpos($custom_timezone, 'UTC-') === 0) {
					$tz = simcal_get_timezone_from_gmt_offset(substr($custom_timezone, 3));
				} else {
					$tz = !empty($custom_timezone) ? $custom_timezone : 'UTC';
				}
			}

			$this->timezone = empty($tz) ? 'UTC' : $tz;
			return;
		}

		$this->site_timezone = $site_tz;
		$this->timezone = simcal_esc_timezone($tz, $this->timezone);
	}

	/**
	 * Set date format.
	 *
	 * @since 3.0.0
	 *
	 * @param string $format PHP datetime format.
	 */
	public function set_date_format($format = '')
	{
		$date_format_custom = $date_format_default = $format;

		if (empty($date_format_custom)) {
			$date_format_option = esc_attr(get_post_meta($this->id, '_calendar_date_format_setting', true));
			$date_format_default = esc_attr(get_option('date_format'));
			$date_format_custom = '';

			if ('use_custom' == $date_format_option) {
				$date_format_custom = esc_attr(get_post_meta($this->id, '_calendar_date_format', true));
			} elseif ('use_custom_php' == $date_format_option) {
				$date_format_custom = esc_attr(get_post_meta($this->id, '_calendar_date_format_php', true));
			}
		}

		$this->date_format = $date_format_custom ? $date_format_custom : $date_format_default;
	}

	/**
	 * Set time format.
	 *
	 * @since 3.0.0
	 *
	 * @param string $format PHP datetime format.
	 */
	public function set_time_format($format = '')
	{
		$time_format_custom = $time_format_default = $format;

		if (empty($time_format_custom)) {
			$time_format_option = esc_attr(get_post_meta($this->id, '_calendar_time_format_setting', true));
			$time_format_default = esc_attr(get_option('time_format'));
			$time_format_custom = '';

			if ('use_custom' == $time_format_option) {
				$time_format_custom = esc_attr(get_post_meta($this->id, '_calendar_time_format', true));
			} elseif ('use_custom_php' == $time_format_option) {
				$time_format_custom = esc_attr(get_post_meta($this->id, '_calendar_time_format_php', true));
			}
		}

		$this->time_format = $time_format_custom ? $time_format_custom : $time_format_default;
	}

	/**
	 * Set date-time separator.
	 *
	 * @since 3.0.0
	 *
	 * @param string $separator A UTF8 character used as separator.
	 */
	public function set_datetime_separator($separator = '')
	{
		if (empty($separator)) {
			$separator = get_post_meta($this->id, '_calendar_datetime_separator', true);
		}

		$separator_spacing = get_post_meta($this->id, '_calendar_datetime_separator_spacing', true);
		if (empty($separator_spacing)) {
			$separator = '&nbsp;' . trim($separator) . '&nbsp;';
		} else {
			$separator = str_replace(' ', '&nbsp;', $separator);
		}
		$this->datetime_separator = esc_html($separator);
	}

	/**
	 * Set start of week.
	 *
	 * @since 3.0.0
	 *
	 * @param int $weekday From 0 (Sunday) to 6 (Friday).
	 */
	public function set_start_of_week($weekday = -1)
	{
		$week_starts = is_int($weekday) ? $weekday : -1;

		if ($week_starts < 0 || $week_starts > 6) {
			$week_starts_setting = get_post_meta($this->id, '_calendar_week_starts_on_setting', true);
			$week_starts = intval(get_option('start_of_week'));

			if ('use_custom' == $week_starts_setting) {
				$week_starts_on = get_post_meta($this->id, '_calendar_week_starts_on', true);
				$week_starts = is_numeric($week_starts_on) ? intval($week_starts_on) : $week_starts;
			}
		}

		$this->week_starts = $week_starts;
	}

	/**
	 * Set calendar start.
	 *
	 * @since 3.0.0
	 *
	 * @param int $timestamp
	 */
	public function set_start($timestamp = 0)
	{
		if (is_int($timestamp) && $timestamp !== 0) {
			$this->start = $timestamp;
			return;
		}

		$start_dt = Carbon::now($this->timezone);

		$calendar_begins = esc_attr(get_post_meta($this->id, '_calendar_begins', true));
		$nth = max(absint(get_post_meta($this->id, '_calendar_begins_nth', true)), 1);

		if ('today' == $calendar_begins) {
			$start_dt = Carbon::today($this->timezone);
		} elseif ('days_before' == $calendar_begins) {
			$start_dt = Carbon::today($this->timezone)->subDays($nth);
		} elseif ('days_after' == $calendar_begins) {
			$start_dt = Carbon::today($this->timezone)->addDays($nth);
		} elseif ('this_week' == $calendar_begins) {
			$week = new Carbon('now', $this->timezone);
			// $week->setWeekStartsAt( $this->week_starts ); # DEPRECATED: Use startOfWeek() below...
			$week->startOfWeek($this->week_starts);
			$start_dt = $week->startOfWeek();
		} elseif ('weeks_before' == $calendar_begins) {
			$week = new Carbon('now', $this->timezone);
			//$week->setWeekStartsAt( $this->week_starts ); # DEPRECATED: Use startOfWeek() below...
			$week->startOfWeek($this->week_starts);
			$start_dt = $week->startOfWeek()->subWeeks($nth);
		} elseif ('weeks_after' == $calendar_begins) {
			$week = new Carbon('now', $this->timezone);
			// $week->setWeekStartsAt( $this->week_starts ); # DEPRECATED: Use startOfWeek() below...
			$week->startOfWeek($this->week_starts);
			$start_dt = $week->startOfWeek()->addWeeks($nth);
		} elseif ('this_month' == $calendar_begins) {
			$start_dt = Carbon::today($this->timezone)->startOfMonth();
		} elseif ('months_before' == $calendar_begins) {
			$start_dt = Carbon::today($this->timezone)->subMonths($nth)->startOfMonth();
		} elseif ('months_after' == $calendar_begins) {
			$start_dt = Carbon::today($this->timezone)->addMonths($nth)->startOfMonth();
		} elseif ('this_year' == $calendar_begins) {
			$start_dt = Carbon::today($this->timezone)->startOfYear()->addHour();
		} elseif ('years_before' == $calendar_begins) {
			$start_dt = Carbon::today($this->timezone)->subYears($nth)->startOfYear();
		} elseif ('years_after' == $calendar_begins) {
			$start_dt = Carbon::today($this->timezone)->addYears($nth)->startOfYear();
		} elseif ('custom_date' == $calendar_begins) {
			if ($date = get_post_meta($this->id, '_calendar_begins_custom_date', true)) {
				$start_dt = Carbon::createFromFormat('Y-m-d', esc_attr($date), $this->timezone)
					->setTimezone($this->timezone)
					->startOfDay();
			}
		}

		$this->start = $start_dt->timestamp;
	}

	/**
	 * Set calendar end.
	 *
	 * @since 3.0.0
	 *
	 * @param int $timestamp
	 */
	public function set_end($timestamp = 0)
	{
		$latest = is_int($timestamp) && $timestamp !== 0 ? $timestamp : $this->latest_event;
		$this->end = $latest > $this->start ? $latest : $this->start;
	}

	/**
	 * Set the calendar to static.
	 *
	 * @since 3.0.0
	 *
	 * @param string|bool $static
	 */
	public function set_static($static = '')
	{
		if (!empty($static) && is_bool($static)) {
			$this->static = $static;
			return;
		}

		if ('yes' == get_post_meta($this->id, '_calendar_is_static', true)) {
			$this->static = true;
			return;
		}

		$this->static = false;
	}

	/**
	 * Input fields for settings page.
	 *
	 * @since 3.0.0
	 *
	 * @return array
	 */
	public function settings_fields()
	{
		return $this->settings;
	}

	/**
	 * Get a calendar view.
	 *
	 * @since 3.0.0
	 *
	 * @param  string $view
	 *
	 * @return Calendar_View
	 */
	abstract public function get_view($view = '');

	/**
	 * Get event HTML parsed by template.
	 *
	 * @since  3.0.0
	 *
	 * @param  Event  $event    Event object to be parsed.
	 * @param  string $template (optional) To use another template or a partial.
	 *
	 * @return string
	 */
	public function get_event_html(Event $event, $template = '')
	{
		$event_builder = new Event_Builder($event, $this);
		// Use the event template to parse tags; if empty, fallback to calendar post content.
		$template = empty($template) ? (empty($event->template) ? $this->events_template : $event->template) : $template;
		return $event_builder->parse_event_template_tags($template);
	}

	/**
	 * Get always-on Event schema microdata for an event wrapper.
	 *
	 * Returns the complete Event node. Callers are responsible for escaping;
	 * Event_Schema::get_allowed_html() is the matching wp_kses() allowlist.
	 *
	 * @since  4.1.2
	 *
	 * @param  Event $event Event object.
	 *
	 * @return string
	 */
	public function get_event_schema_meta(Event $event)
	{
		$event_schema = new Event_Schema($event);

		return $event_schema->get_schema_meta();
	}

	/**
	 * Get Event schema microdata to supplement a parsed event template.
	 *
	 * Returns only the properties no event template tag supplies, so it can be
	 * emitted alongside the parsed event template without adding a second value
	 * for a property that template already provides. The markup is already
	 * filtered through wp_kses(), so views can echo it directly inside their
	 * schema.org/Event wrapper.
	 *
	 * @since  4.3.3
	 *
	 * @param  Event $event Event object.
	 *
	 * @return string
	 */
	public function get_event_supplemental_schema_meta(Event $event)
	{
		$event_schema = new Event_Schema($event);

		return wp_kses($event_schema->get_supplemental_schema_meta(), Event_Schema::get_allowed_html());
	}

	/**
	 * Get "Add to Google Calendar" link.
	 *
	 * Instance method so subclasses can override it. Prefer this when a
	 * Calendar instance is available (e.g. template tags).
	 *
	 * @since  3.1.3
	 *
	 * @param  Event  $event    Event object to be parsed.
	 *
	 * @return string
	 */
	public function get_add_to_gcal_url(Event $event)
	{
		return self::build_add_to_gcal_url($event);
	}

	/**
	 * Build an "Add to Google Calendar" URL without a Calendar instance.
	 *
	 * Use when no Calendar object is available (e.g. SC Event single pages).
	 * Subclasses that customize the URL should override get_add_to_gcal_url().
	 *
	 * @since 4.2.3
	 *
	 * @param Event $event Event object to be parsed.
	 *
	 * @return string
	 */
	public static function build_add_to_gcal_url(Event $event)
	{
		$base_url = 'https://calendar.google.com/calendar/render';
		// Was https://www.google.com/calendar/render

		// Start & end date/time in specific format for GCal.
		// &dates=20160504T110000/20160504T170000
		// No "Z"s tacked on to preserve source timezone.
		// All day events remove time component, but need to add a full day to show up correctly.
		$is_all_day = true == $event->whole_day;
		$gcal_dt_format = $is_all_day ? 'Ymd' : 'Ymd\THi00';
		$gcal_begin_dt = $event->start_dt->format($gcal_dt_format);
		/* keynet fix - copy() prevents day being added each time called! */
		$end_dt_raw = $is_all_day ? $event->end_dt->copy()->addDay() : $event->end_dt;
		$gcal_end_dt = $end_dt_raw->format($gcal_dt_format);
		$gcal_dt_string = $gcal_begin_dt . '/' . $gcal_end_dt;

		// "details" (description) should work even when blank.
		// "location" (address) should work with an address, just a name or blank.
		$params = [
			'action' => 'TEMPLATE',
			'text' => rawurlencode(wp_strip_all_tags((string) $event->title)),
			'dates' => $gcal_dt_string,
			'details' => rawurlencode(wp_strip_all_tags((string) $event->description)),
			'location' => rawurlencode(wp_strip_all_tags((string) ($event->start_location['address'] ?? ''))),
			'trp' => 'false',
		];

		// "ctz" (timezone) arg should be included unless all-day OR 'UTC'.
		if (!$is_all_day && 'UTC' !== $event->timezone) {
			$params['ctz'] = rawurlencode($event->timezone);
		}

		$url =
			$base_url .
			'?' .
			implode(
				'&',
				array_map(
					function ($k, $v) {
						return $k . '=' . $v;
					},
					array_keys($params),
					array_values($params),
				),
			);

		return $url;
	}

	/**
	 * Output the calendar markup.
	 *
	 * @since 3.0.0
	 *
	 * @param string $view The calendar view to display.
	 */
	public function html($view = '')
	{
		$view = empty($view) ? $this->view : $this->get_view($view);

		if ($view instanceof Calendar_View) {
			if (!empty($this->errors) && current_user_can('manage_options')) {
				echo '<pre><code>';
				foreach ($this->errors as $error) {
					echo esc_html($error);
				}
				echo '</code></pre>';
			}

			$this->render_view_shell($view, true);
			$this->render_empty_events_notice();
		}
	}

	/**
	 * Render a single calendar view shell.
	 *
	 * @since 4.2.0
	 *
	 * @param Calendar_View $view        Calendar view instance.
	 * @param bool          $powered_by  Whether to output the powered-by credit.
	 * @param bool          $html_hooks  Whether to fire before/after HTML actions.
	 */
	protected function render_view_shell($view, $powered_by = true, $html_hooks = true)
	{
		if (!($view instanceof Calendar_View)) {
			return;
		}

		// Get a CSS class from the class name of the calendar view (minus namespace part).
		$view_name = implode('-', array_map('lcfirst', explode('_', strtolower(get_class($view)))));
		$view_class = substr($view_name, strrpos($view_name, '\\') + 1);

		$calendar_class = trim(
			implode(
				' simcal-',
				apply_filters('simcal_calendar_class', ['simcal-calendar', $this->type, $view_class], $this->id),
			),
		);

		echo '<div class="' .
			esc_attr($calendar_class) .
			'" ' .
			'data-calendar-id="' .
			esc_attr($this->id) .
			'" ' .
			'data-timezone="' .
			esc_attr($this->timezone) .
			'" ' .
			'data-offset="' .
			esc_attr($this->offset) .
			'" ' .
			'data-week-start="' .
			esc_attr($this->week_starts) .
			'" ' .
			'data-calendar-start="' .
			esc_attr($this->start) .
			'" ' .
			'data-calendar-end="' .
			esc_attr($this->end) .
			'" ' .
			'data-events-first="' .
			esc_attr($this->earliest_event) .
			'" ' .
			'data-events-last="' .
			esc_attr($this->latest_event) .
			'"' .
			'>';

		if ($html_hooks) {
			do_action('simcal_calendar_html_before', $this->id);
		}

		$view->html();

		if ($html_hooks) {
			do_action('simcal_calendar_html_after', $this->id);
		}

		if ($powered_by) {
			$this->render_powered_by();
		}

		echo '</div>';
	}

	/**
	 * Whether the current user can see frontend diagnostic notices.
	 *
	 * Administrators and Editors can see these notices. Site visitors cannot.
	 *
	 * @since 4.2.0
	 *
	 * @return bool
	 */
	protected function user_can_view_empty_events_notice()
	{
		$can_view = current_user_can('edit_others_posts');

		/**
		 * Filter whether the current user can see the empty-events diagnostic notice.
		 *
		 * @since 4.2.0
		 *
		 * @param bool     $can_view Whether the user can view the notice.
		 * @param Calendar $calendar Calendar instance.
		 */
		return (bool) apply_filters('simcal_user_can_view_empty_events_notice', $can_view, $this);
	}

	/**
	 * Output an admin-only notice when no events are displayed.
	 *
	 * Helps administrators and editors diagnose missing events, commonly caused
	 * by a private Google Calendar or private events.
	 *
	 * @since 4.2.0
	 */
	protected function render_empty_events_notice()
	{
		if (!$this->user_can_view_empty_events_notice()) {
			return;
		}

		// A failed refresh must not look like a private Google Calendar.
		if ('' !== $this->cache_refresh_notice) {
			echo '<div class="simcal-empty-events-notice" role="note">';
			echo '<p>' . esc_html($this->cache_refresh_notice) . '</p>';
			echo '<p class="simcal-empty-events-notice-meta">';
			echo esc_html__('Only administrators and editors can see this notice.', 'google-calendar-events');
			echo '</p>';
			echo '</div>';
			return;
		}

		$has_errors = !empty($this->errors);
		$has_no_events = empty($this->events);
		$show_notice = $has_errors || $has_no_events;

		/**
		 * Filter whether to display the empty-events diagnostic notice.
		 *
		 * @since 4.2.0
		 *
		 * @param bool     $show_notice Whether to show the notice.
		 * @param Calendar $calendar    Calendar instance.
		 */
		if (!apply_filters('simcal_show_empty_events_notice', $show_notice, $this)) {
			return;
		}

		$docs_base =
			simcal_get_url('docs') . '/why-the-google-calendar-pro-add-on-is-essential-for-displaying-private-events/';
		$docs_url = function_exists('simcal_ga_campaign_url')
			? simcal_ga_campaign_url($docs_base, 'core-plugin', 'empty-events-notice')
			: add_query_arg(
				[
					'utm_source' => 'inside-plugin',
					'utm_medium' => 'link',
					'utm_campaign' => 'core-plugin',
					'utm_content' => 'empty-events-notice',
				],
				$docs_base,
			);

		/**
		 * Filter the prerequisites documentation URL shown in the empty-events notice.
		 *
		 * @since 4.2.0
		 *
		 * @param string   $docs_url Documentation URL.
		 * @param Calendar $calendar Calendar instance.
		 */
		$docs_url = apply_filters('simcal_empty_events_notice_docs_url', $docs_url, $this);

		echo '<div class="simcal-empty-events-notice" role="note">';
		echo '<p>';
		echo wp_kses(
			sprintf(
				/* translators: %s: URL to the prerequisites documentation. */
				__(
					'No events are showing. This often happens when the Google Calendar or its events are set to private. The calendar must be public, and events should not be private. <a href="%s" target="_blank" rel="noopener noreferrer">View prerequisites</a>.',
					'google-calendar-events',
				),
				esc_url($docs_url),
			),
			[
				'a' => [
					'href' => true,
					'target' => true,
					'rel' => true,
				],
			],
		);
		echo '</p>';
		echo '<p class="simcal-empty-events-notice-meta">';
		echo esc_html__('Only administrators and editors can see this notice.', 'google-calendar-events');
		echo '</p>';
		echo '</div>';
	}

	/**
	 * Output the powered-by credit.
	 *
	 * @since 4.2.0
	 */
	protected function render_powered_by()
	{
		$poweredby = get_post_meta($this->id, '_poweredby', true);

		// Old calendars show the credit only when opted in, as before.
		// New calendars created after the cutoff always show the credit when no Pro add-on has a valid license.
		if ('yes' == $poweredby || simcal_is_powered_by_mandatory($this->id)) {
			$align = is_rtl() ? 'left' : 'right';
			$credit = sprintf(
				/* translators: %s: URL to the Simple Calendar website */
				__('Powered by <a href="%s" target="_blank">Simple Calendar</a>', 'google-calendar-events'),
				esc_url(simcal_get_url('home')),
			);

			echo '<small class="simcal-powered simcal-align-' . esc_attr($align) . '">' . wp_kses_post($credit) . '</small>';
		}
	}
}
