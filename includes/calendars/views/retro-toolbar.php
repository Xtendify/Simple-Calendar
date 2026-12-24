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
		// The color is the only dynamic part. The padding and radius live in the stylesheet
		// under the modifier class, so they apply only when the admin option is checked.
		$background = $calendar->retro_header_background();
		$class = 'simcal-calendar-head simcal-retro-header simcal-retro-header-retro';
		$style = '';
		if ('' !== $background) {
			$class .= ' simcal-retro-header-has-bg';
			$style = ' style="--simcal-retro-header-bg: ' . esc_attr($background) . ';"';
		}

		echo '<header class="' . esc_attr($class) . '"' . $style . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<div class="simcal-retro-toolbar-nav">';
		echo $nav_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '</div>';
		$calendar->render_retro_switcher($active_slug);
		echo '</header>';
	}
}
