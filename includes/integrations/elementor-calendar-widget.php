<?php
/**
 * Elementor Calendar Widget
 *
 * @package SimpleCalendar\Integrations
 */
namespace SimpleCalendar\Integrations;

if (!defined('ABSPATH')) {
	exit();
}

if (!class_exists('\Elementor\Widget_Base')) {
	return;
}

/**
 * Simple Calendar Elementor widget.
 *
 * Lets Elementor pages embed a published calendar feed.
 *
 * @since 3.6.0
 */
class Elementor_Calendar_Widget extends \Elementor\Widget_Base
{
	/**
	 * Widget type name.
	 *
	 * @since 3.6.0
	 *
	 * @return string
	 */
	public function get_name()
	{
		return Elementor::WIDGET_NAME;
	}

	/**
	 * Widget title.
	 *
	 * @since 3.6.0
	 *
	 * @return string
	 */
	public function get_title()
	{
		return __('Simple Calendar', 'google-calendar-events');
	}

	/**
	 * Widget icon.
	 *
	 * @since 3.6.0
	 *
	 * @return string
	 */
	public function get_icon()
	{
		return 'eicon-calendar';
	}

	/**
	 * Widget categories.
	 *
	 * @since 3.6.0
	 *
	 * @return string[]
	 */
	public function get_categories()
	{
		return ['simple-calendar', 'general'];
	}

	/**
	 * Widget search keywords.
	 *
	 * @since 3.6.0
	 *
	 * @return string[]
	 */
	public function get_keywords()
	{
		return ['calendar', 'event', 'google', 'simple calendar'];
	}

	/**
	 * Reload the preview when the selected calendar changes.
	 *
	 * Calendar markup and scripts are rendered in PHP.
	 *
	 * @since 3.6.0
	 *
	 * @return bool
	 */
	public function is_reload_preview_required()
	{
		return true;
	}

	/**
	 * Register widget controls.
	 *
	 * @since 3.6.0
	 */
	protected function register_controls()
	{
		$this->start_controls_section('section_calendar', [
			'label' => __('Calendar', 'google-calendar-events'),
		]);

		$options = [
			'' => __('Select a calendar', 'google-calendar-events'),
		];
		$calendars = simcal_get_calendars('', false);
		if (!empty($calendars) && is_array($calendars)) {
			foreach ($calendars as $id => $name) {
				$options[(string) $id] = $name;
			}
		}

		$this->add_control('calendar_id', [
			'label' => __('Calendar', 'google-calendar-events'),
			'type' => \Elementor\Controls_Manager::SELECT,
			'options' => $options,
			'default' => '',
		]);

		$this->end_controls_section();
	}

	/**
	 * Render the selected calendar.
	 *
	 * @since 3.6.0
	 */
	protected function render()
	{
		$calendar_id = absint($this->get_settings_for_display('calendar_id'));

		if ($calendar_id < 1) {
			if (Elementor::is_preview()) {
				echo '<p class="simcal-elementor-placeholder">' .
					esc_html__('Select a calendar to display.', 'google-calendar-events') .
					'</p>';
			}
			return;
		}

		if ('calendar' !== get_post_type($calendar_id) || 'publish' !== get_post_status($calendar_id)) {
			if (Elementor::is_preview()) {
				echo '<p class="simcal-elementor-placeholder">' .
					esc_html__('The selected calendar is not available.', 'google-calendar-events') .
					'</p>';
			}
			return;
		}

		echo '<div class="simcal-elementor-calendar">';
		simcal_print_calendar($calendar_id);
		echo '</div>';
	}

	/**
	 * Render plain content for Elementor exports.
	 *
	 * @since 3.6.0
	 */
	public function render_plain_content()
	{
		$calendar_id = absint($this->get_settings_for_display('calendar_id'));
		if ($calendar_id > 0) {
			echo '[calendar id="' . esc_attr((string) $calendar_id) . '"]';
		}
	}
}
