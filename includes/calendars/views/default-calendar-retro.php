<?php
/**
 * Default Calendar - Retro View
 *
 * @package SimpleCalendar/Calendars
 */
namespace SimpleCalendar\Calendars\Views;

use SimpleCalendar\Abstracts\Calendar_View;
use SimpleCalendar\Calendars\Default_Calendar;

if (!defined('ABSPATH')) {
	exit();
}

/**
 * Default Calendar: Retro view.
 *
 * Loads the assets for every view a visitor can switch to. The switcher and
 * each view's markup are printed by Default_Calendar.
 */
class Default_Calendar_Retro implements Calendar_View
{
	/**
	 * Calendar.
	 *
	 * @access public
	 * @var Default_Calendar|string
	 */
	public $calendar = null;

	/**
	 * Constructor.
	 *
	 * @since 4.3.3
	 *
	 * @param string|Default_Calendar $calendar
	 */
	public function __construct($calendar = '')
	{
		$this->calendar = $calendar;
	}

	/**
	 * Get the view parent calendar type.
	 *
	 * @since  4.3.3
	 *
	 * @return string
	 */
	public function get_parent()
	{
		return 'default-calendar';
	}

	/**
	 * Get the view type.
	 *
	 * @since  4.3.3
	 *
	 * @return string
	 */
	public function get_type()
	{
		return 'retro';
	}

	/**
	 * Get the view name.
	 *
	 * @since  4.3.3
	 *
	 * @return string
	 */
	public function get_name()
	{
		return __('Retro', 'google-calendar-events');
	}

	/**
	 * Load a Retro pane the page did not print.
	 *
	 * Month and list navigation stay on the grid and list panes.
	 *
	 * @since 4.3.5
	 */
	public function add_ajax_actions()
	{
		add_action('wp_ajax_simcal_default_calendar_draw_retro_pane', [$this, 'draw_retro_pane_ajax']);
		add_action('wp_ajax_nopriv_simcal_default_calendar_draw_retro_pane', [$this, 'draw_retro_pane_ajax']);
	}

	/**
	 * Ajax callback for switching the Retro pane.
	 *
	 * @since 4.3.5
	 */
	public function draw_retro_pane_ajax()
	{
		$id = isset($_POST['id']) ? absint($_POST['id']) : 0;
		$slug = isset($_POST['view']) ? sanitize_key(wp_unslash($_POST['view'])) : '';

		if (!$id || !in_array($slug, Default_Calendar::retro_pane_slugs(), true)) {
			wp_send_json_error('Missing arguments in retro view ajax request.');
		}

		$post = get_post($id);
		if (!$post || 'calendar' !== $post->post_type) {
			wp_send_json_error('Calendar not found.');
		}

		if ('publish' !== $post->post_status && !current_user_can('read_post', $id)) {
			wp_send_json_error('You do not have permission to view this calendar.');
		}

		$calendar = simcal_get_calendar($id);
		if (
			!($calendar instanceof Default_Calendar) ||
			!($calendar->view instanceof Calendar_View) ||
			'retro' !== $calendar->view->get_type()
		) {
			wp_send_json_error('Calendar not found.');
		}

		// The view being switched to opens on the month the shared header shows.
		$year = isset($_POST['year']) ? absint($_POST['year']) : 0;
		$month = isset($_POST['month']) ? absint($_POST['month']) : 0;
		$calendar->retro_start_at_month($year, $month);

		$html = $calendar->render_retro_pane($slug);
		if ('' === $html) {
			wp_send_json_error('Calendar view not found.');
		}

		wp_send_json_success([
			'html' => $html,
			'nav' => $calendar->last_retro_nav,
			'styles' => $calendar->retro_pane_style_tags($slug),
		]);
	}

	/**
	 * Scripts to load when this view is displayed.
	 *
	 * The grid pane registers qTip and the shared default calendar script.
	 *
	 * @since  4.3.3
	 *
	 * @return array
	 */
	public function scripts()
	{
		return (new Default_Calendar_Grid_Retro($this->calendar))->scripts();
	}

	/**
	 * Styles to load when this view is displayed.
	 *
	 * @since  4.3.3
	 *
	 * @return array
	 */
	public function styles()
	{
		// Shared chrome only. The active pane's stylesheet is enqueued with that pane.
		$styles = (new Default_Calendar_Grid_Retro($this->calendar))->styles();
		unset($styles['simcal-default-calendar-grid-retro']);

		return $styles;
	}

	/**
	 * Markup is printed by Default_Calendar::html_retro().
	 *
	 * @since 4.3.3
	 */
	public function html() {}
}
