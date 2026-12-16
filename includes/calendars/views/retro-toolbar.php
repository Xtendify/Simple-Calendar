<?php
/**
 * Retro shared header and view switcher.
 *
 * @package SimpleCalendar/Calendars
 */
namespace SimpleCalendar\Calendars\Views;

use SimpleCalendar\Calendars\Default_Calendar;

if (!defined('ABSPATH')) {
	exit();
}

/**
 * One header for every Retro pane.
 *
 * Prev, title, and next come from the active pane. The switcher sits in the
 * same row, so the bar does not need to be positioned from JavaScript.
 */
class Retro_Toolbar
{
	/**
	 * Print the shared header.
	 *
	 * @since 4.3.5
	 *
	 * @param Default_Calendar $calendar
	 * @param string           $active_slug Pane that is selected.
	 * @param string           $nav_html    Escaped prev/title/next markup, or empty when that pane hides its header.
	 */
	public static function render(Default_Calendar $calendar, $active_slug, $nav_html)
	{
		echo '<header class="simcal-calendar-head simcal-retro-header simcal-retro-header-retro">';
		echo '<div class="simcal-retro-toolbar-nav">';
		echo $nav_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '</div>';
		$calendar->render_retro_switcher($active_slug);
		echo '</header>';
	}
}
