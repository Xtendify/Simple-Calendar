<?php
/**
 * Elementor Integration
 *
 * @package SimpleCalendar\Integrations
 */
namespace SimpleCalendar\Integrations;

if (!defined('ABSPATH')) {
	exit();
}

/**
 * Elementor integration.
 *
 * Registers the Simple Calendar widget and helpers used to detect calendars
 * stored in Elementor page data.
 *
 * @since 3.6.0
 */
class Elementor
{
	/**
	 * Elementor widget type name.
	 *
	 * @var string
	 */
	const WIDGET_NAME = 'simple-calendar';

	/**
	 * Hook Elementor widget registration.
	 *
	 * @since 3.6.0
	 */
	public function __construct()
	{
		add_action('elementor/widgets/register', [$this, 'register_widgets']);
		add_action('elementor/elements/categories_registered', [$this, 'register_category']);
	}

	/**
	 * Register the Simple Calendar Elementor category.
	 *
	 * @since 3.6.0
	 *
	 * @param \Elementor\Elements_Manager $elements_manager Elementor elements manager.
	 */
	public function register_category($elements_manager)
	{
		$elements_manager->add_category('simple-calendar', [
			'title' => __('Simple Calendar', 'google-calendar-events'),
			'icon' => 'eicon-calendar',
		]);
	}

	/**
	 * Register Elementor widgets.
	 *
	 * @since 3.6.0
	 *
	 * @param \Elementor\Widgets_Manager $widgets_manager Elementor widgets manager.
	 */
	public function register_widgets($widgets_manager)
	{
		if (!class_exists('\Elementor\Widget_Base')) {
			return;
		}

		require_once SIMPLE_CALENDAR_INC . 'integrations/elementor-calendar-widget.php';
		$widgets_manager->register(new Elementor_Calendar_Widget());
	}

	/**
	 * Whether the current request is an Elementor editor preview.
	 *
	 * @since 3.6.0
	 *
	 * @return bool
	 */
	public static function is_preview()
	{
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Preview query arg is set by Elementor.
		return isset($_GET['elementor-preview']) && class_exists('\Elementor\Plugin');
	}

	/**
	 * Whether Elementor data contains a Simple Calendar widget.
	 *
	 * @since 3.6.0
	 *
	 * @param mixed $data Elementor data array or JSON string.
	 * @return bool
	 */
	public static function data_has_calendar_widget($data)
	{
		$unknown = false;
		$ids = self::calendar_ids_from_data($data, $unknown);

		return !empty($ids) || $unknown;
	}

	/**
	 * Calendar ids referenced by Simple Calendar widgets in Elementor data.
	 *
	 * @since 3.6.0
	 *
	 * @param mixed $data    Elementor data array or JSON string.
	 * @param bool  $unknown Set when a widget has no calendar id.
	 * @return int[]
	 */
	public static function calendar_ids_from_data($data, &$unknown)
	{
		$ids = [];

		if (is_string($data) && '' !== $data) {
			$decoded = json_decode($data, true);
			if (json_last_error() === JSON_ERROR_NONE) {
				$data = $decoded;
			} else {
				if (false !== strpos($data, '"widgetType":"' . self::WIDGET_NAME . '"')) {
					$unknown = true;
				}
				return $ids;
			}
		}

		if (!is_array($data)) {
			return $ids;
		}

		self::collect_calendar_ids($data, $ids, $unknown);

		return $ids;
	}

	/**
	 * Walk Elementor elements and collect Simple Calendar widget ids.
	 *
	 * @since 3.6.0
	 *
	 * @param array $elements Elementor elements.
	 * @param int[] $ids      Collected calendar ids.
	 * @param bool  $unknown  Set when a widget has no calendar id.
	 */
	private static function collect_calendar_ids($elements, &$ids, &$unknown)
	{
		$is_widget =
			isset($elements['widgetType']) &&
			self::WIDGET_NAME === $elements['widgetType'] &&
			isset($elements['elType']) &&
			'widget' === $elements['elType'];

		if ($is_widget) {
			$calendar_id = 0;
			if (isset($elements['settings']['calendar_id'])) {
				$calendar_id = absint($elements['settings']['calendar_id']);
			}
			if ($calendar_id > 0) {
				$ids[] = $calendar_id;
			} else {
				$unknown = true;
			}
		}

		foreach ($elements as $value) {
			if (is_array($value)) {
				self::collect_calendar_ids($value, $ids, $unknown);
			}
		}
	}
}
