<?php
/**
 * Shared functions
 *
 * Functions shared by both back end and front end components.
 *
 * @package SimpleCalendar/Functions
 */

if (!defined('ABSPATH')) {
	exit();
}

use SimpleCalendar\plugin_deps\Carbon\Carbon;

/**
 * Check if there is a calendar.
 *
 * @since  3.0.0
 *
 * @return bool
 */
function is_simple_calendar()
{
	if (is_singular()) {
		global $post, $post_type;

		if ('calendar' == $post_type) {
			return true;
		} else {
			if (false !== get_post_meta($post->ID, '_simcal_attach_calendar_id', true)) {
				return true;
			}
			if (has_shortcode($post->post_content, 'calendar')) {
				return true;
			}
		}
	}

	return false;
}

function simcal_log_error($text)
{
	if (true === WP_DEBUG) {
		error_log($text);
	}
	return true;
}

/**
 * Get plugin URL.
 *
 * @param  string $url
 *
 * @return string
 */
function simcal_get_url($url)
{
	return \SimpleCalendar\plugin()->get_url($url);
}

/**
 * Whether any premium add-on has a valid, verified license.
 *
 * Used to gate free-plugin features such as removing the "Powered by" credit.
 *
 * @since 4.3.2
 *
 * @return bool
 */
function simcal_has_valid_addon_license()
{
	$has_valid = false;
	$statuses = get_option('simple-calendar_licenses_status', []);

	if (is_array($statuses)) {
		foreach ($statuses as $status) {
			if ('valid' === $status) {
				$has_valid = true;
				break;
			}
		}
	}

	/**
	 * Filter whether a valid premium add-on license is active.
	 *
	 * @since 4.3.2
	 *
	 * @param bool $has_valid True when at least one add-on license status is "valid".
	 */
	return (bool) apply_filters('simcal_has_valid_addon_license', $has_valid);
}

/**
 * UTC cutoff for mandatory Powered by behavior on new calendars.
 *
 * Calendars created on or after this date use the new rules; older calendars keep the previous optional setting.
 *
 * @since 4.3.2
 *
 * @return string MySQL datetime in UTC.
 */
function simcal_get_powered_by_cutoff_datetime()
{
	/**
	 * Filter the Powered by feature cutoff datetime (UTC).
	 *
	 * @since 4.3.2
	 *
	 * @param string $datetime MySQL datetime string in UTC.
	 */
	return (string) apply_filters('simcal_powered_by_cutoff_datetime', '2026-11-10 00:00:00');
}

/**
 * Whether a calendar was created on or after the Powered by cutoff.
 *
 * @since 4.3.2
 *
 * @param int $calendar_id Calendar post ID.
 *
 * @return bool
 */
function simcal_is_powered_by_cutoff_calendar($calendar_id)
{
	$calendar_id = absint($calendar_id);
	$post = get_post($calendar_id);

	if (!$post || 'calendar' !== $post->post_type) {
		return false;
	}

	$gmt = $post->post_date_gmt;
	if (empty($gmt) || '0000-00-00 00:00:00' === $gmt) {
		$gmt = get_gmt_from_date($post->post_date);
	}

	$is_cutoff = $gmt >= simcal_get_powered_by_cutoff_datetime();

	/**
	 * Filter whether a calendar is subject to the Powered by cutoff rules.
	 *
	 * @since 4.3.2
	 *
	 * @param bool $is_cutoff   Whether the calendar is on/after the cutoff.
	 * @param int  $calendar_id Calendar post ID.
	 */
	return (bool) apply_filters('simcal_is_powered_by_cutoff_calendar', $is_cutoff, $calendar_id);
}

/**
 * Whether the Powered by credit is mandatory for a calendar.
 *
 * True only for calendars created on/after the cutoff when no Pro add-on has a valid license.
 * Old calendars are never mandatory and keep the previous optional behavior.
 *
 * @since 4.3.2
 *
 * @param int $calendar_id Calendar post ID.
 *
 * @return bool
 */
function simcal_is_powered_by_mandatory($calendar_id)
{
	$mandatory = simcal_is_powered_by_cutoff_calendar($calendar_id) && !simcal_has_valid_addon_license();

	/**
	 * Filter whether the Powered by credit is mandatory for a calendar.
	 *
	 * @since 4.3.2
	 *
	 * @param bool $mandatory   Whether the credit is mandatory.
	 * @param int  $calendar_id Calendar post ID.
	 */
	return (bool) apply_filters('simcal_is_powered_by_mandatory', $mandatory, absint($calendar_id));
}

/**
 * Whether the admin can show/manage the Spread the Word setting for a calendar.
 *
 * Old calendars: always visible. New calendars: only when a Pro add-on license is valid.
 *
 * @since 4.3.2
 *
 * @param int $calendar_id Calendar post ID.
 *
 * @return bool
 */
function simcal_can_manage_powered_by($calendar_id)
{
	$calendar_id = absint($calendar_id);
	$can_manage = true;

	if (simcal_is_powered_by_cutoff_calendar($calendar_id)) {
		$can_manage = simcal_has_valid_addon_license();
	}

	/**
	 * Filter whether the Spread the Word setting can be managed for a calendar.
	 *
	 * @since 4.3.2
	 *
	 * @param bool $can_manage  Whether the setting is shown and editable.
	 * @param int  $calendar_id Calendar post ID.
	 */
	return (bool) apply_filters('simcal_can_manage_powered_by', $can_manage, $calendar_id);
}

/**
 * Get events feed types.
 *
 * @since  3.0.0
 *
 * @return array
 */
function simcal_get_feed_types()
{
	$objects = \SimpleCalendar\plugin()->objects;
	return $objects instanceof \SimpleCalendar\Objects ? $objects->get_feed_types() : [];
}

/**
 * Check if the SC Event post type is enabled.
 *
 * The post type is visible by default. Site owners who do not author local events
 * can hide it from Settings > General, which removes its admin menu item and drops
 * "SC Event" from the calendar event source dropdown.
 *
 * @since  4.3.3
 *
 * @return bool
 */
function simcal_is_sc_event_post_type_enabled()
{
	$settings = get_option('simple-calendar_settings_calendars');
	$hidden =
		isset($settings['general']['hide_sc_event_post_type']) && 'yes' === $settings['general']['hide_sc_event_post_type'];

	/**
	 * Filter whether the SC Event post type is enabled.
	 *
	 * @since 4.3.3
	 *
	 * @param bool $enabled
	 */
	return (bool) apply_filters('simcal_is_sc_event_post_type_enabled', !$hidden);
}

/**
 * Check if any calendar uses a given event source type.
 *
 * The event source of a calendar is stored as a `calendar_feed` term on the
 * calendar post, so this looks for a single calendar carrying that term.
 *
 * @since  4.3.3
 *
 * @param  string $feed_type Feed type slug, e.g. 'sc-event'.
 *
 * @return bool
 */
function simcal_has_calendars_using_feed_type($feed_type)
{
	$feed_type = sanitize_title($feed_type);

	if (empty($feed_type) || !taxonomy_exists('calendar_feed')) {
		return false;
	}

	$query = new WP_Query([
		'post_type' => 'calendar',
		// Every status, trash included: a trashed calendar can be restored later, so it
		// still counts as using the source.
		'post_status' => array_keys(get_post_stati()),
		'posts_per_page' => 1,
		'fields' => 'ids',
		'no_found_rows' => true,
		'update_post_meta_cache' => false,
		'update_post_term_cache' => false,
		'tax_query' => [
			[
				'taxonomy' => 'calendar_feed',
				'field' => 'slug',
				'terms' => $feed_type,
			],
		],
	]);

	$has_calendars = $query->have_posts();
	wp_reset_postdata();

	return $has_calendars;
}

/**
 * Get human-readable feed type labels without bootstrapping feed objects.
 *
 * @since  4.0.6
 *
 * @return array
 */
function simcal_get_feed_type_labels()
{
	$labels = apply_filters('simcal_feed_type_labels', []);
	$types = simcal_get_feed_types();

	foreach ($types as $type) {
		if (!isset($labels[$type])) {
			$labels[$type] = ucwords(str_replace('-', ' ', $type));
		}
	}

	// Hide the local events source when the SC Event post type is disabled.
	if (!simcal_is_sc_event_post_type_enabled()) {
		unset($labels['sc-event']);
	}

	return $labels;
}

/**
 * Get an events feed.
 *
 * @since  3.0.0
 *
 * @param  string|int|object $object
 *
 * @return null|\SimpleCalendar\Abstracts\Feed
 */
function simcal_get_feed($object)
{
	$objects = \SimpleCalendar\plugin()->objects;
	return $objects instanceof \SimpleCalendar\Objects ? $objects->get_feed($object) : null;
}

/**
 * Get calendar types.
 *
 * @since  3.0.0
 *
 * @return array
 */
function simcal_get_calendar_types()
{
	$objects = \SimpleCalendar\plugin()->objects;
	return $objects instanceof \SimpleCalendar\Objects ? $objects->get_calendar_types() : [];
}

/**
 * Get a calendar.
 *
 * @since  3.0.0
 *
 * @param  string|int|object|WP_Post $object
 *
 * @return null|\SimpleCalendar\Abstracts\Calendar
 */
function simcal_get_calendar($object)
{
	$objects = \SimpleCalendar\plugin()->objects;
	return $objects instanceof \SimpleCalendar\Objects ? $objects->get_calendar($object) : null;
}

/**
 * Get a calendar view.
 *
 * @since  3.0.0
 *
 * @param  int    $id
 * @param  string $name
 *
 * @return mixed
 */
function simcal_get_calendar_view($id = 0, $name = '')
{
	$objects = \SimpleCalendar\plugin()->objects;
	return $objects instanceof \SimpleCalendar\Objects ? $objects->get_calendar_view($id, $name) : false;
}

/**
 * Print a calendar.
 *
 * @since  3.0.0
 *
 * @param  int|object|WP_Post $object
 *
 * @return void
 */
function simcal_print_calendar($object)
{
	$calendar = simcal_get_calendar($object);

	if ($calendar instanceof \SimpleCalendar\Abstracts\Calendar) {
		$calendar->html();
	}
}

/**
 * Common scripts variables.
 *
 * Variables to print in scripts localization
 *
 * @since  3.0.0
 *
 * @return array
 */
function simcal_common_scripts_variables()
{
	$vars = [
		'ajax_url' => \SimpleCalendar\plugin()->ajax_url(),
		'nonce' => wp_create_nonce('simcal'),
		'locale' => \SimpleCalendar\plugin()->locale,
		'text_dir' => is_rtl() ? 'rtl' : 'ltr',
		'months' => [
			'full' => simcal_get_calendar_names_i18n('month', 'full'),
			'short' => simcal_get_calendar_names_i18n('month', 'short'),
		],
		'days' => [
			'full' => simcal_get_calendar_names_i18n('day', 'full'),
			'short' => simcal_get_calendar_names_i18n('day', 'short'),
		],
		'meridiem' => simcal_get_calendar_names_i18n('meridiem'),
		'expand_events' => __('Show more events', 'google-calendar-events'),
		'collapse_events' => __('Hide additional events', 'google-calendar-events'),
		'sc_event' => [
			'start_required' => __('Start datetime is required.', 'google-calendar-events'),
			'end_required' => __('End datetime is required.', 'google-calendar-events'),
			'end_after_start' => __('End datetime must be greater than the start datetime.', 'google-calendar-events'),
			'location_no_results' => __('No matching locations found.', 'google-calendar-events'),
			'location_search_error' => __('Could not look up locations. Please try again.', 'google-calendar-events'),
		],
	];

	return array_merge($vars, apply_filters('simcal_common_scripts_variables', []));
}

/**
 * Get feed IDs and names.
 *
 * @since  3.0.0
 *
 * @param  string|int|array $exclude Id or array of ids to drop from results.
 * @param  bool $cached Use cached query.
 *
 * @return array Associative array with ids as keys and feed titles as values.
 */
function simcal_get_calendars($exclude = '', $cached = true)
{
	$calendars = get_transient('_simple-calendar_feed_ids');

	if (!$calendars || $cached === false) {
		$posts = get_posts([
			'post_type' => 'calendar',
			'posts_per_page' => -1,
			'orderby' => 'title',
			'order' => 'ASC',
			'no_found_rows' => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		]);

		$calendars = [];
		foreach ($posts as $post) {
			$calendars[(int) $post->ID] = $post->post_title;
		}

		set_transient('_simple-calendar_feed_ids', $calendars, 604800);
	}

	if (!empty($exclude)) {
		if (is_numeric($exclude)) {
			unset($calendars[intval($exclude)]);
		} elseif (is_array($exclude)) {
			array_diff_key($calendars, array_map('intval', array_keys($exclude)));
		}
	}

	return $calendars;
}

/**
 * Get localized list of months or day names.
 *
 * Each day or month matches the array index (0-11 for months or 0-6 for days).
 *
 * @since  3.0.0
 *
 * @param  string $group Either 'month', 'day' or 'meridiem' names to localize.
 * @param  string $style Return names in 'short' or 'full' form (default full long form).
 *
 * @return array
 */
function simcal_get_calendar_names_i18n($group, $style = 'full')
{
	$names = [];

	if (in_array($group, ['month', 'day', 'meridiem'])) {
		$format = '';
		$length = 0;

		$date = Carbon::now();

		if ('month' == $group) {
			$date->month(0)->startOfMonth();
			$format = 'short' == $style ? 'M' : 'F';
			$length = 11;
		} elseif ('day' == $group) {
			$date->next(6);
			$format = 'short' == $style ? 'D' : 'l';
			$length = 6;
		} elseif ('meridiem' == $group) {
			$date->startOfDay();
			$am = $date->addHour(1)->getTimestamp();
			$pm = $date->addHours(13)->getTimestamp();
			return [
				'AM' => date_i18n('A', $am),
				'am' => date_i18n('a', $am),
				'PM' => date_i18n('A', $pm),
				'pm' => date_i18n('a', $pm),
			];
		}

		$i = 0;
		while ($i <= $length) {
			if ('month' == $group) {
				$date->addMonths(1);
			} else {
				$date->addDays(1);
			}
			$names[strval($i)] = date_i18n($format, $date->getTimestamp());
			$i++;
		}
	}

	return $names;
}

/**
 * Default event template.
 *
 * @since  3.0.0
 *
 * @return string
 */
function simcal_default_event_template()
{
	$content = '<strong>' . '[title]' . '</strong>';
	$content .= "\n\n";
	$content .= '[when]' . "\n";
	$content .= '[location]';
	$content .= "\n";
	$content .= '<div>' . '[description]' . '</div>';
	$content .= "\n" . '[link newwindow="yes"]' . __('See more details', 'google-calendar-events') . '[/link]';

	return apply_filters('simcal_default_event_template', $content);
}

/**
 * Convert block editor markup in an event template to HTML.
 *
 * Event templates are stored in calendar post content and parsed as HTML plus
 * template tags. The block editor may save that content with block comments,
 * which must be rendered or removed before tags are parsed.
 *
 * @since  4.5.0
 *
 * @param  string $template Event template content.
 *
 * @return string
 */
function simcal_normalize_event_template($template)
{
	$template = (string) $template;

	if ('' === $template) {
		return $template;
	}

	if (function_exists('has_blocks') && has_blocks($template) && function_exists('do_blocks')) {
		$template = do_blocks($template);
	}

	$template = preg_replace('/<!--\s*\/?wp:[\s\S]*?-->/', '', $template);

	return is_string($template) ? $template : '';
}

/**
 * Get day, month, year order in a datetime format string.
 *
 * Returns an array with d, m, y for keys and a order number.
 * If either d, m, y is not found in date format, order value is false.
 *
 * @since  3.0.0
 *
 * @param  string $date_format
 *
 * @return array
 */
function simcal_get_date_format_order($date_format)
{
	$d = strpbrk($date_format, 'Dj');
	$m = strpbrk($date_format, 'FMmn');
	$y = strpbrk($date_format, 'Yy');

	$pos = [
		'd' => !empty($d) ? strpos($date_format, $d) : '',
		'm' => !empty($m) ? strpos($date_format, $m) : '',
		'y' => !empty($y) ? strpos($date_format, $y) : '',
	];

	// @TODO When one date piece is not found, perhaps fallback to ISO standard position.

	$order = [];
	foreach ($pos as $k => $v) {
		$order[$k] = $v;
	}
	ksort($order);

	return $order;
}

/**
 * Get WordPress timezone setting.
 *
 * Always returns a valid timezone string even when the setting is a GMT offset.
 *
 * @since  3.0.0
 *
 * @return null|string
 */
function simcal_get_wp_timezone()
{
	$timezone = get_option('timezone_string');

	if (empty($timezone)) {
		$gmt = get_option('gmt_offset');
		$timezone = simcal_get_timezone_from_gmt_offset($gmt);
	}

	return $timezone;
}

/**
 * Get a timezone from a GMT offset.
 *
 * Converts a numeric offset into a valid timezone string.
 *
 * @since  3.0.0
 *
 * @param  string|float $offset
 *
 * @return null|string
 */
function simcal_get_timezone_from_gmt_offset($offset)
{
	if (is_numeric($offset)) {
		if (0 === intval($offset)) {
			return 'UTC';
		} else {
			$offset = floatval($offset) * 3600;
		}

		$timezone = timezone_name_from_abbr('', $offset, false);
		// This is buggy and might return false:
		// @see http://php.net/manual/en/function.timezone-name-from-abbr.php#86928
		// Therefore:
		if (false == $timezone) {
			$list = timezone_abbreviations_list();
			foreach ($list as $abbr) {
				foreach ($abbr as $city) {
					if ($offset == $city['offset']) {
						return $city['timezone_id'];
					}
				}
			}
		}

		return $timezone;
	}

	return null;
}

/**
 * Convert a timezone string to a numeric offset.
 *
 * @since  3.0.0
 *
 * @param  string $timezone
 *
 * @return int Unix time offset
 */
function simcal_get_timezone_offset($timezone)
{
	return \Carbon\Carbon::now($timezone)->offset;
}

/**
 * Escape timezone string.
 *
 * @since  3.0.0
 *
 * @param  string $tz
 * @param  mixed  $default
 *
 * @return mixed|string
 */
function simcal_esc_timezone($tz, $default = 'UTC')
{
	return in_array($tz, timezone_identifiers_list()) ? $tz : $default;
}

/**
 * Clear plugin-level transients (OAuth throttles, Pro tokens, auxiliary caches).
 *
 * @since 4.0.6
 */
function simcal_delete_plugin_transients()
{
	delete_transient('simcal_oauth_token_check_throttle');

	$auth_token = get_option('simple_calendar_auth_site_token');
	if (!empty($auth_token)) {
		delete_transient('simcal_oauth_calendar_list_' . md5((string) $auth_token));
	}

	delete_transient('simple-calendar_google-pro-access-token');

	global $wpdb;

	$like_patterns = [
		$wpdb->esc_like('_transient__simple-calendar_feed_id_') . '%',
		$wpdb->esc_like('_transient_timeout__simple-calendar_feed_id_') . '%',
	];

	foreach ($like_patterns as $pattern) {
		$wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", $pattern));
	}

	simcal_delete_feed_transients();

	do_action('simcal_delete_plugin_transients');
}

/**
 * Whether this request should ignore feed transients and store a fresh copy.
 *
 * Logged-in users who can edit posts may append `update_cache=true` to a
 * front-end URL. Each calendar on that page loads the latest events and
 * writes them back to the feed cache so later visitors see the update.
 * Public visitors keep using the existing cache.
 *
 * @since 4.3.4
 *
 * @return bool
 */
function simcal_request_updates_feed_cache()
{
	if (empty($_GET['update_cache'])) {
		return false;
	}

	$flag = strtolower(sanitize_text_field(wp_unslash($_GET['update_cache'])));
	if (!in_array($flag, ['1', 'true', 'yes'], true)) {
		return false;
	}

	if (!is_user_logged_in() || !current_user_can('edit_posts')) {
		return false;
	}

	/**
	 * Filter whether the current request refreshes calendar feed caches.
	 *
	 * @since 4.3.4
	 *
	 * @param bool $refresh True when an authorized update_cache request is active.
	 */
	return (bool) apply_filters('simcal_request_updates_feed_cache', true);
}

/**
 * Keep a forced feed refresh out of page caches.
 *
 * @since 4.3.4
 */
function simcal_send_feed_cache_refresh_headers()
{
	if (simcal_request_updates_feed_cache()) {
		nocache_headers();
	}
}
add_action('template_redirect', 'simcal_send_feed_cache_refresh_headers', 0);

/**
 * Clear feed transients cache.
 *
 * @since  3.0.0
 *
 * @param  string|int|array|\WP_Post $id
 *
 * @return bool
 */
function simcal_delete_feed_transients($id = '')
{
	$clear_plugin_transients = '' === $id;

	$grouped_ids =
		is_numeric($id) || $id instanceof WP_Post
			? get_post_meta($id instanceof WP_Post ? $id->ID : $id, '_grouped_calendars_ids', true)
			: null;

	// If there are group IDs we need to construct an array to pass along with the grouped IDs + the original $post_id
	if (is_array($grouped_ids)) {
		$temp_id = $id;
		$id = $grouped_ids;
		$id[] = $temp_id;
	}

	if (is_numeric($id)) {
		$id = intval($id) > 0 ? absint($id) : array_keys(simcal_get_calendars());
	} elseif ($id instanceof WP_Post) {
		$id = $id->ID;
	} elseif (is_array($id)) {
		$id = array_map(static function ($item) {
			return $item instanceof WP_Post ? $item->ID : absint($item);
		}, $id);
	} else {
		$id = array_keys(simcal_get_calendars('', true));
	}

	$feed_types = simcal_get_feed_types();
	$calendar_ids = is_array($id) ? $id : [$id];

	// Grouped calendars that pick their children by category store them in _grouped_calendars_category.
	if (!$clear_plugin_transients) {
		$category_children = [];
		foreach ($calendar_ids as $calendar_id) {
			$calendar_id = absint($calendar_id);
			if ($calendar_id < 1 || 'category' !== get_post_meta($calendar_id, '_grouped_calendars_source', true)) {
				continue;
			}

			$categories = get_post_meta($calendar_id, '_grouped_calendars_category', true);
			if (empty($categories) || !is_array($categories)) {
				continue;
			}

			$children = get_posts([
				'post_type' => 'calendar',
				'tax_query' => [
					[
						'taxonomy' => 'calendar_category',
						'field' => 'term_id',
						'terms' => array_map('absint', $categories),
					],
				],
				'nopaging' => true,
				'fields' => 'ids',
			]);
			$category_children = array_merge($category_children, $children);
		}

		if (!empty($category_children)) {
			$calendar_ids = array_unique(array_merge($calendar_ids, $category_children));
		}
	}

	foreach ($calendar_ids as $calendar_id) {
		$calendar_id = absint($calendar_id);
		if ($calendar_id < 1) {
			continue;
		}

		foreach ($feed_types as $feed_type) {
			$transient_key = '_simple-calendar_feed_id_' . strval($calendar_id) . '_' . $feed_type;
			delete_transient($transient_key);
			if (function_exists('simcal_feed_lock_release')) {
				simcal_feed_lock_release($transient_key);
			}
		}
		/**
		 * Clear Pro ICS subscription feed cache for this calendar.
		 *
		 * @since 4.1.0
		 *
		 * @param int $calendar_id Calendar post ID.
		 */
		do_action('simcal_clear_ics_feed_cache', $calendar_id);
		/**
		 * Fires after feed transients for a calendar are deleted.
		 *
		 * @since 4.3.2
		 *
		 * @param int $calendar_id Calendar post ID.
		 */
		do_action('simcal_deleted_feed_transients', $calendar_id);
	}

	return delete_transient('_simple-calendar_feed_ids');
}

/**
 * How long a failed events fetch is remembered before the feed is requested again.
 *
 * @since 4.3.6
 *
 * @return int Seconds.
 */
function simcal_feed_error_cache_ttl()
{
	/**
	 * Filter how long a failed events fetch is cached.
	 *
	 * @since 4.3.6
	 *
	 * @param int $ttl Seconds.
	 */
	return max(absint(apply_filters('simcal_feed_error_cache_ttl', 2 * MINUTE_IN_SECONDS)), 1);
}

/**
 * Read a transient straight from its backing store.
 *
 * WordPress remembers missing options for the rest of the request, so get_transient()
 * can't observe a value another request wrote a moment ago.
 *
 * @since 4.3.6
 *
 * @param  string $transient_key
 * @return mixed False when missing or expired.
 */
function simcal_read_transient_uncached($transient_key)
{
	if (wp_using_ext_object_cache()) {
		// Force a backend read. Some drop-ins remember misses for the rest of the request.
		return wp_cache_get($transient_key, 'transient', true);
	}

	global $wpdb;

	$timeout = $wpdb->get_var(
		$wpdb->prepare(
			"SELECT option_value FROM {$wpdb->options} WHERE option_name = %s",
			'_transient_timeout_' . $transient_key,
		),
	);
	if (null !== $timeout && (int) $timeout < time()) {
		return false;
	}

	$value = $wpdb->get_var(
		$wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", '_transient_' . $transient_key),
	);

	return null === $value ? false : maybe_unserialize($value);
}

/**
 * Take the fetch lock for a feed transient.
 *
 * @since 4.3.6
 *
 * @param  string $transient_key
 * @param  int    $ttl Seconds after which an abandoned lock expires.
 * @return bool   True when this request holds the lock.
 */
function simcal_feed_lock_acquire($transient_key, $ttl = 30)
{
	global $wpdb;

	$lock_key = $transient_key . '_lock';
	$now = time();
	$expires = $now + $ttl;

	if (wp_using_ext_object_cache()) {
		return (bool) wp_cache_add($lock_key, $expires, 'transient', $ttl);
	}

	$option = '_transient_' . $lock_key;

	$inserted = $wpdb->query(
		$wpdb->prepare(
			"INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'no')",
			$option,
			$expires,
		),
	);

	if (1 === $inserted) {
		return true;
	}

	$taken_over = $wpdb->query(
		$wpdb->prepare(
			"UPDATE {$wpdb->options} SET option_value = %s WHERE option_name = %s AND CAST(option_value AS UNSIGNED) < %d",
			$expires,
			$option,
			$now,
		),
	);

	return 1 === $taken_over;
}

/**
 * Release the fetch lock for a feed transient.
 *
 * @since 4.3.6
 *
 * @param string $transient_key
 */
function simcal_feed_lock_release($transient_key)
{
	delete_transient($transient_key . '_lock');
}

/**
 * Get a cached feed, or wait briefly for the request that is already fetching it.
 *
 * @since 4.3.6
 *
 * @param  string $transient_key
 * @param  int    $max_wait  Seconds to wait for another request's fetch.
 * @param  bool   $owns_lock Set to true when this request acquired the fetch lock.
 * @return mixed
 */
function simcal_feed_cache_get_or_wait($transient_key, $max_wait = 5, &$owns_lock = false)
{
	$owns_lock = false;
	$cached = get_transient($transient_key);

	if (false !== $cached) {
		return $cached;
	}

	$owns_lock = simcal_feed_lock_acquire($transient_key);
	if ($owns_lock) {
		return false;
	}

	$deadline = microtime(true) + $max_wait;
	while (microtime(true) < $deadline) {
		usleep(250000);

		$cached = simcal_read_transient_uncached($transient_key);
		if (false !== $cached) {
			return $cached;
		}

		$lock_expires = simcal_read_transient_uncached($transient_key . '_lock');
		if (false === $lock_expires || (int) $lock_expires < time()) {
			break;
		}
	}

	$owns_lock = simcal_feed_lock_acquire($transient_key);

	return false;
}
