<?php
/**
 * Front End Assets
 *
 * @package SimpleCalendar;
 */
namespace SimpleCalendar;

use SimpleCalendar\Abstracts\Calendar_View;
use SimpleCalendar\Calendars\Default_Calendar;

if (!defined('ABSPATH')) {
	exit();
}

/**
 * Front end scripts and styles.
 *
 * Loads scripts and styles based on the requested calendar view.
 *
 * @since 3.0.0
 */
class Assets
{
	/**
	 * Scripts.
	 *
	 * @access private
	 * @var array
	 */
	private $scripts = [];

	/**
	 * Styles.
	 *
	 * @access private
	 * @var array
	 */
	private $styles = [];

	/**
	 * Disable styles.
	 *
	 * @access public
	 * @var bool
	 */
	public $disable_styles = false;

	/**
	 * Flag to track if assets have been scheduled for loading.
	 *
	 * @access private
	 * @var bool
	 */
	private static $assets_scheduled = false;

	/**
	 *  Disable lazy loading of scripts.
	 *
	 * @access private
	 * @var bool
	 */
	private $disable_lazy_loading = false;

	/**
	 * Hook in tabs.
	 *
	 * @since 3.0.0
	 */
	public function __construct()
	{
		$settings = get_option('simple-calendar_settings_advanced');

		if (isset($settings['optimisation']['disable_css'])) {
			$this->disable_styles = 'yes' == $settings['optimisation']['disable_css'] ? true : false;
		}

		if (isset($settings['optimisation']['disable_lazy_loading'])) {
			$this->disable_lazy_loading = 'yes' == $settings['optimisation']['disable_lazy_loading'] ? true : false;
		}

		add_action('init', [$this, 'register'], 20);
		add_action('init', [$this, 'enqueue'], 40);
	}

	/**
	 * Register scripts and styles.
	 *
	 * @since 3.0.0
	 */
	public function register()
	{
		do_action('simcal_register_assets');
	}

	/**
	 * Enqueue scripts and styles.
	 * Add action to check post type and shortcode when post is available
	 * @since 3.0.0
	 */
	public function enqueue()
	{
		// If lazy loading is disabled, load scripts on all pages
		if ($this->disable_lazy_loading) {
			// Load scripts unconditionally on all pages
			$this->schedule_assets();
		} else {
			// Lazy loading enabled: conditionally load only when needed
			add_action('wp', [$this, 'check_load_assets']);

			// Additional hook for page builders that process content later
			add_action('template_redirect', [$this, 'check_load_assets'], 5);
		}
	}

	/**
	 * Check if we should load assets.
	 *
	 * Enhanced to support all registered shortcodes (calendar, simple_calendar, gcal)
	 * and detect shortcodes in page builder content including Avada's Fusion Builder.
	 *
	 * @since 3.5.6
	 */
	public function check_load_assets()
	{
		// Prevent duplicate scheduling
		if (self::$assets_scheduled) {
			return;
		}

		// Only load assets if it's a calendar post type or if we detect calendar shortcode
		$load_assets = false;

		if (is_singular('calendar')) {
			$load_assets = true;
		}

		// Elementor preview can insert a calendar before the page is saved.
		if (!$load_assets && Integrations\Elementor::is_preview()) {
			$load_assets = true;
		}

		if (is_singular() && !$load_assets) {
			global $post;
			// Check for all registered shortcodes in post content
			$shortcodes = ['calendar', 'simple_calendar', 'gcal'];
			foreach ($shortcodes as $shortcode) {
				if (isset($post->post_content) && has_shortcode($post->post_content, $shortcode)) {
					$load_assets = true;

					break;
				}
			}

			// Check for shortcodes in Avada builder content and other meta fields
			if (!$load_assets && isset($post->ID)) {
				$load_assets = $this->check_builder_content($post->ID);
			}
		}

		// Also check for shortcodes in widgets and other content areas
		if (!$load_assets) {
			$load_assets = $this->check_widgets_and_other_content();
		}

		if ($load_assets) {
			$this->schedule_assets();
		}
	}

	/**
	 * Schedule assets to be loaded on wp_enqueue_scripts hook.
	 *
	 * @since 3.5.7
	 */
	private function schedule_assets()
	{
		self::$assets_scheduled = true;

		add_action('wp_enqueue_scripts', [$this, 'load'], 10);

		do_action('simcal_enqueue_assets');

		// Improves compatibility with themes and plugins using Isotope and Masonry.
		add_action(
			'wp_enqueue_scripts',
			function () {
				if (wp_script_is('simcal-qtip', 'enqueued')) {
					wp_enqueue_script(
						'simplecalendar-imagesloaded',
						SIMPLE_CALENDAR_ASSETS . 'generated/vendor/imagesloaded.pkgd.min.js',
						['simcal-qtip'],
						SIMPLE_CALENDAR_VERSION,
						true,
					);
				}
			},
			1000,
		);
	}

	/**
	 * Check for shortcodes in Avada builder content and other meta fields.
	 *
	 * @since 3.5.6
	 *
	 * @param int $post_id Post ID to check
	 * @return bool True if shortcode found, false otherwise
	 */
	private function check_builder_content($post_id)
	{
		$shortcodes = ['calendar', 'simple_calendar', 'gcal'];

		// Check Avada builder content
		// Note: Avada uses various meta keys for storing builder content
		// Additional Avada meta keys for different versions/builders
		$avada_meta_keys = [
			'_fusion_builder_content', // Standard Fusion Builder
			'_fusion_builder_content_backup', // Fusion Builder backup
			'_avada_page_options', // Avada page options
			'_fusion_page_options', // Fusion page options
			'_fusion', // Fusion Builder
			'_page_bg_color', // Page background
			'_content_bg_color', // Content background
			'fusion_builder_custom_css', // Custom CSS
		];

		foreach ($avada_meta_keys as $meta_key) {
			$avada_content = get_post_meta($post_id, $meta_key, true);

			// Handle both string and array content
			if (!empty($avada_content)) {
				if (is_string($avada_content)) {
					foreach ($shortcodes as $shortcode) {
						if (has_shortcode($avada_content, $shortcode)) {
							return true;
						}
					}
				} elseif (is_array($avada_content)) {
					// Recursively search through array data
					if ($this->search_shortcode_in_array($avada_content, $shortcodes)) {
						return true;
					}
				} elseif (is_object($avada_content)) {
					// Convert object to string representation for search
					$content_string = print_r($avada_content, true);
					if (!empty($content_string)) {
						foreach ($shortcodes as $shortcode) {
							if (strpos($content_string, '[' . $shortcode) !== false) {
								return true;
							}
						}
					}
				}
			}
		}

		// Check for other common page builder meta fields
		$builder_fields = [
			'_elementor_data', // Elementor
			'_wpb_shortcodes_content', // Visual Composer
			'_et_pb_old_content', // Divi Builder
			'panels_data', // Page Builder by SiteOrigin
			'_beaver_builder_data', // Beaver Builder
			'_fl_builder_data', // Beaver Builder Lite
		];

		foreach ($builder_fields as $field) {
			$content = get_post_meta($post_id, $field, true);
			if (!empty($content)) {
				// For JSON data, decode and search
				if (is_string($content) && (strpos($content, '{') === 0 || strpos($content, '[') === 0)) {
					$decoded = json_decode($content, true);
					// Check for JSON decode errors
					if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
						if ($this->search_shortcode_in_array($decoded, $shortcodes)) {
							return true;
						}
						if (
							'_elementor_data' === $field &&
							Integrations\Elementor::data_has_calendar_widget($decoded)
						) {
							return true;
						}
					}
				}
				// For regular content, check all shortcodes
				else {
					// Ensure $content is a string before calling has_shortcode()
					if (is_string($content)) {
						foreach ($shortcodes as $shortcode) {
							if (has_shortcode($content, $shortcode)) {
								return true;
							}
						}
					}
				}
			}
		}

		// Additional check: search all meta fields for the post
		// This catches any custom Avada builder implementation
		$all_meta = get_post_meta($post_id);
		if (!empty($all_meta) && is_array($all_meta)) {
			foreach ($all_meta as $meta_key => $meta_value) {
				// Skip if it's a fusion or avada key (already checked above)
				if (strpos($meta_key, 'fusion') !== false || strpos($meta_key, 'avada') !== false) {
					continue;
				}

				// Convert to string for searching
				$value_string = is_array($meta_value) ? json_encode($meta_value) : (string) $meta_value;

				if (!empty($value_string) && strlen($value_string) > 10) {
					foreach ($shortcodes as $shortcode) {
						if (strpos($value_string, '[' . $shortcode) !== false || has_shortcode($value_string, $shortcode)) {
							return true;
						}
					}
				}
			}
		}

		return false;
	}

	/**
	 * Check for shortcodes in widgets and other content areas.
	 *
	 * @since 3.5.6
	 *
	 * @return bool True if shortcode found, false otherwise
	 */
	private function check_widgets_and_other_content()
	{
		$shortcodes = ['calendar', 'simple_calendar', 'gcal'];

		// Check if any widgets contain shortcodes
		$widgets = get_option('widget_gce_widget');
		if (!empty($widgets) && is_array($widgets)) {
			foreach ($widgets as $settings) {
				if (!empty($settings) && is_array($settings) && isset($settings['calendar_id'])) {
					return true; // Widget found, assets needed
				}
			}
		}

		// Check theme customizer content
		$customizer_content = get_theme_mod('custom_css', '');
		if (!empty($customizer_content) && is_string($customizer_content)) {
			foreach ($shortcodes as $shortcode) {
				if (has_shortcode($customizer_content, $shortcode)) {
					return true;
				}
			}
		}

		// Check for shortcodes in footer/header content
		$footer_content = get_theme_mod('footer_text', '');
		if (!empty($footer_content) && is_string($footer_content)) {
			foreach ($shortcodes as $shortcode) {
				if (has_shortcode($footer_content, $shortcode)) {
					return true;
				}
			}
		}

		return false;
	}

	/**
	 * Recursively search for shortcode in array data.
	 *
	 * @since 3.5.6
	 *
	 * @param array $data Array to search
	 * @param array $shortcodes Array of shortcodes to search for
	 * @return bool True if shortcode found, false otherwise
	 */
	private function search_shortcode_in_array($data, $shortcodes)
	{
		foreach ($data as $key => $value) {
			if (is_string($value)) {
				foreach ($shortcodes as $shortcode) {
					if (has_shortcode($value, $shortcode)) {
						return true;
					}
				}
			} elseif (is_array($value) && $this->search_shortcode_in_array($value, $shortcodes)) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Load scripts and styles.
	 *
	 * @since 3.0.0
	 */
	public function load()
	{
		$detected = $this->detect_calendar_views();
		$use_detected = !empty($detected['views']) && empty($detected['unknown']);
		$names = $use_detected ? $detected['views'] : $this->all_calendar_view_names();

		$scripts = [];
		$styles = [];
		foreach ($names as $name) {
			$view = simcal_get_calendar_view(0, $name);
			if (!($view instanceof Calendar_View)) {
				continue;
			}

			$scripts[] = $view->scripts();
			$styles[] = $view->styles();
		}

		// Widget views are already included when detection succeeds.
		if (!$use_detected) {
			$this->get_widgets_assets();
		}

		$scripts = $this->align_shared_script_dependencies($scripts);
		$scripts = $this->dedupe_script_localization($scripts);
		$this->scripts = apply_filters('simcal_front_end_scripts', $scripts);
		// First check if there is a multi-dimensional array of scripts
		if (isset($this->scripts[0])) {
			foreach ($this->scripts as $script) {
				$this->load_scripts($script);
			}
		} else {
			$this->load_scripts($this->scripts);
		}
		$this->styles = apply_filters('simcal_front_end_styles', $styles);
		// First check if there is a multi-dimensional array of styles
		if (isset($this->styles[0])) {
			foreach ($this->styles as $style) {
				$this->load_styles($style);
			}
		} else {
			$this->load_styles($this->styles);
		}
	}

	/**
	 * Get widgets assets.
	 *
	 * @since 3.0.0
	 */
	public function get_widgets_assets()
	{
		$widgets = get_option('widget_gce_widget');

		if (!empty($widgets) && is_array($widgets)) {
			foreach ($widgets as $settings) {
				if (!empty($settings) && is_array($settings)) {
					if (isset($settings['calendar_id'])) {
						$view = simcal_get_calendar_view(absint($settings['calendar_id']));

						if ($view instanceof Calendar_View) {
							add_filter(
								'simcal_front_end_scripts',
								function ($scripts) use ($view) {
									if (is_array($scripts)) {
										return array_merge($scripts, $view->scripts());
									} else {
										return $view->scripts();
									}
								},
								100,
								2,
							);
							add_filter(
								'simcal_front_end_styles',
								function ($styles) use ($view) {
									if (is_array($styles)) {
										return array_merge($styles, $view->styles());
									} else {
										return $view->styles();
									}
								},
								100,
								2,
							);
						}
					}
				}
			}
		}
	}

	/**
	 * Scripts.
	 *
	 * @since 3.0.0
	 *
	 * @param array $scripts
	 */
	public function load_scripts($scripts)
	{
		// Only load if not disabled in the settings
		if (!empty($scripts) && is_array($scripts)) {
			foreach ($scripts as $script => $v) {
				/** Plugin compatibility fixes */

				// Dequeue moment.js if detected from WP Simple Pay Pro.
				if (wp_script_is('stripe-checkout-pro-moment', 'enqueued') && $script == 'simcal-fullcal-moment') {
					continue;
				}

				if (!empty($v['src'])) {
					// Enqueued individually so we can dequeue if already enqueued by another plugin.
					// TODO Rework dependencies part (or remove completely).

					$src = esc_url($v['src']);
					$in_footer = isset($v['in_footer']) ? $v['in_footer'] : false;
					$deps = isset($v['deps']) ? $v['deps'] : [];
					// Allow add-ons to pass their own version so their asset URLs bust caches independently of core.
					$ver = !empty($v['ver']) ? $v['ver'] : SIMPLE_CALENDAR_VERSION;

					wp_enqueue_script($script, $src, $deps, $ver, $in_footer);

					if (!empty($v['localize']) && is_array($v['localize'])) {
						foreach ($v['localize'] as $object => $l10n) {
							wp_localize_script($script, $object, $l10n);
						}
					}
				} elseif (is_string($v) && !empty($v)) {
					wp_enqueue_script($v);
				}
			}
		}
	}

	/**
	 * Styles.
	 *
	 * @since 3.0.0
	 *
	 * @param array $styles
	 */
	public function load_styles($styles)
	{
		// Only load if not disabled in the settings
		if (!empty($styles) && is_array($styles) && false === $this->disable_styles) {
			foreach ($styles as $style => $v) {
				if (!empty($v['src'])) {
					// Enqueued individually so we can dequeue if already enqueued by another plugin.
					// TODO Rework dependencies part (or remove completely).

					$src = esc_url($v['src']);
					$media = isset($v['media']) ? $v['media'] : 'all';
					$deps = isset($v['deps']) ? $v['deps'] : [];
					// Allow add-ons to pass their own version so their asset URLs bust caches independently of core.
					$ver = !empty($v['ver']) ? $v['ver'] : SIMPLE_CALENDAR_VERSION;

					wp_enqueue_style($style, $src, $deps, $ver, $media);
				} elseif (is_string($v) && !empty($v)) {
					wp_enqueue_style($v);
				}
			}
		}
	}

	/**
	 * Calendar views rendered on the current page.
	 *
	 * An unidentifiable shortcode sets unknown so every view can still load.
	 *
	 * @return array{views:string[],unknown:bool}
	 */
	private function detect_calendar_views()
	{
		$ids = [];
		$unknown = false;
		$shortcodes = ['calendar', 'simple_calendar', 'gcal'];
		// Meta keys we can attribute to calendar ids when stored as strings.
		$attributed_fields = [
			'_fusion_builder_content',
			'_fusion_builder_content_backup',
			'_elementor_data',
			'_wpb_shortcodes_content',
			'_et_pb_old_content',
		];

		if (is_singular('calendar')) {
			$ids[] = (int) get_queried_object_id();
		}

		if (is_singular()) {
			$post = get_post();
			if ($post instanceof \WP_Post) {
				$ids = array_merge($ids, $this->calendar_ids_in_content($post->post_content, $unknown));
				foreach ($attributed_fields as $field) {
					$content = get_post_meta($post->ID, $field, true);
					if (is_string($content)) {
						$ids = array_merge($ids, $this->calendar_ids_in_content($content, $unknown));
						if ('_elementor_data' === $field) {
							$ids = array_merge($ids, Integrations\Elementor::calendar_ids_from_data($content, $unknown));
						}
					} elseif (!empty($content) && $this->content_has_calendar_shortcode($content, $shortcodes)) {
						// Array/object builder meta: presence known, calendar id is not.
						$unknown = true;
					} elseif ('_elementor_data' === $field && Integrations\Elementor::data_has_calendar_widget($content)) {
						$ids = array_merge($ids, Integrations\Elementor::calendar_ids_from_data($content, $unknown));
					}
				}

				if ($this->broader_sources_have_unattributed_shortcode($post->ID, $attributed_fields, $shortcodes)) {
					$unknown = true;
				}
			}
		}

		if ($this->theme_mods_have_calendar_shortcode($shortcodes)) {
			$unknown = true;
		}

		// Preview can switch calendars before the new view assets would be detected.
		if (Integrations\Elementor::is_preview()) {
			$unknown = true;
		}

		$instances = get_option('widget_gce_widget');
		$sidebars = wp_get_sidebars_widgets();
		if (is_array($instances) && is_array($sidebars)) {
			foreach ($sidebars as $sidebar => $widgets) {
				if ('wp_inactive_widgets' === $sidebar || !is_array($widgets)) {
					continue;
				}
				foreach ($widgets as $widget_id) {
					if (!preg_match('/^gce_widget-(\d+)$/', $widget_id, $match)) {
						continue;
					}
					$settings = isset($instances[$match[1]]) ? $instances[$match[1]] : null;
					if (is_array($settings) && !empty($settings['calendar_id'])) {
						$ids[] = absint($settings['calendar_id']);
					}
				}
			}
		}

		$names = [];
		foreach (array_unique($ids) as $id) {
			if ($id < 1) {
				continue;
			}
			$names = array_merge($names, $this->asset_view_names_for_calendar($id));
		}

		return [
			'views' => array_values(array_unique($names)),
			'unknown' => $unknown,
		];
	}

	/**
	 * Whether check_load_assets()-only sources contain a calendar shortcode we cannot map to an id.
	 *
	 * @param int      $post_id
	 * @param string[] $attributed_fields Meta keys already scanned for ids.
	 * @param string[] $shortcodes
	 * @return bool
	 */
	private function broader_sources_have_unattributed_shortcode($post_id, $attributed_fields, $shortcodes)
	{
		$unattributed_fields = [
			'panels_data',
			'_beaver_builder_data',
			'_fl_builder_data',
			'_avada_page_options',
			'_fusion_page_options',
			'_fusion',
			'_page_bg_color',
			'_content_bg_color',
			'fusion_builder_custom_css',
		];

		foreach ($unattributed_fields as $field) {
			$content = get_post_meta($post_id, $field, true);
			if (!empty($content) && $this->content_has_calendar_shortcode($content, $shortcodes)) {
				return true;
			}
		}

		$skip = array_fill_keys(array_merge($attributed_fields, $unattributed_fields), true);
		$all_meta = get_post_meta($post_id);
		if (!empty($all_meta) && is_array($all_meta)) {
			foreach ($all_meta as $meta_key => $meta_value) {
				if (isset($skip[$meta_key])) {
					continue;
				}
				$value_string = is_array($meta_value) ? wp_json_encode($meta_value) : (string) reset($meta_value);
				if (!empty($value_string) && strlen($value_string) > 10) {
					foreach ($shortcodes as $shortcode) {
						if (false !== strpos($value_string, '[' . $shortcode) || has_shortcode($value_string, $shortcode)) {
							return true;
						}
					}
				}
			}
		}

		return false;
	}

	/**
	 * Theme mods scanned by check_load_assets() but not mapped to calendar ids.
	 *
	 * @param string[] $shortcodes
	 * @return bool
	 */
	private function theme_mods_have_calendar_shortcode($shortcodes)
	{
		foreach (['custom_css', 'footer_text'] as $mod) {
			$content = get_theme_mod($mod, '');
			if (!is_string($content) || '' === $content) {
				continue;
			}
			foreach ($shortcodes as $shortcode) {
				if (has_shortcode($content, $shortcode)) {
					return true;
				}
			}
		}

		return false;
	}

	/**
	 * Whether mixed builder meta content contains a calendar shortcode.
	 *
	 * @param mixed    $content
	 * @param string[] $shortcodes
	 * @return bool
	 */
	private function content_has_calendar_shortcode($content, $shortcodes)
	{
		if (is_string($content)) {
			if ('' !== $content && ('{' === $content[0] || '[' === $content[0])) {
				$decoded = json_decode($content, true);
				if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
					return $this->search_shortcode_in_array($decoded, $shortcodes);
				}
			}
			foreach ($shortcodes as $shortcode) {
				if (has_shortcode($content, $shortcode)) {
					return true;
				}
			}
			return false;
		}

		if (is_array($content)) {
			return $this->search_shortcode_in_array($content, $shortcodes);
		}

		if (is_object($content)) {
			$content_string = print_r($content, true);
			foreach ($shortcodes as $shortcode) {
				if (false !== strpos($content_string, '[' . $shortcode)) {
					return true;
				}
			}
		}

		return false;
	}

	/**
	 * Calendar ids referenced by shortcodes in a string.
	 *
	 * @param string $content
	 * @param bool   $unknown Set when a shortcode has no calendar id.
	 * @return int[]
	 */
	private function calendar_ids_in_content($content, &$unknown)
	{
		$ids = [];
		if (!is_string($content) || '' === $content) {
			return $ids;
		}

		if (!preg_match_all('/\[(calendar|simple_calendar|gcal)\b([^\]]*)\]/', $content, $matches, PREG_SET_ORDER)) {
			return $ids;
		}

		foreach ($matches as $match) {
			// Builder meta (e.g. _elementor_data) stores attributes JSON-escaped: id=\"5\".
			if (preg_match('/\bid\s*=\s*\\\\?["\']?(\d+)/', $match[2], $id_match)) {
				$ids[] = (int) $id_match[1];
			} else {
				$unknown = true;
			}
		}

		return $ids;
	}

	/**
	 * Asset view names for one calendar, including a mobile list sibling.
	 *
	 * @param int $id
	 * @return string[]
	 */
	private function asset_view_names_for_calendar($id)
	{
		$names = [];
		$view = simcal_get_calendar_view($id);

		if ($view instanceof Calendar_View) {
			$type = $view->get_type();
			$names[] = $view->get_parent() . '-' . $type;
			if ('default-calendar' === $view->get_parent() && 'retro' === $type) {
				$names[] = 'default-calendar-' . Default_Calendar::retro_requested_pane($id);
			}
			if (
				'default-calendar' === $view->get_parent() &&
				'grid' === $type &&
				'yes' === get_post_meta($id, '_default_calendar_grid_desktop_list_mobile', true)
			) {
				$names[] = 'default-calendar-list';
			}

			return $names;
		}

		$terms = wp_get_object_terms($id, 'calendar_type', ['fields' => 'slugs']);
		$meta = get_post_meta($id, '_calendar_view', true);
		$saved = is_array($meta) && isset($meta['default-calendar']) ? $meta['default-calendar'] : '';
		if (!is_wp_error($terms) && is_array($terms) && in_array('default-calendar', $terms, true) && '' === $saved) {
			// Matches Default_Calendar::get_view('') which defaults to grid.
			$names[] = 'default-calendar-grid';
		}

		return $names;
	}

	/**
	 * Every registered calendar view, used when the page views cannot be identified.
	 *
	 * @return string[]
	 */
	private function all_calendar_view_names()
	{
		$names = [];
		$types = simcal_get_calendar_types();

		foreach ($types as $calendar => $views) {
			foreach ($views as $view) {
				$names[] = $calendar . '-' . $view;
			}
		}

		return $names;
	}

	/**
	 * Keep qTip as a dependency of the shared calendar script when any view needs it.
	 *
	 * @param array $scripts
	 * @return array
	 */
	private function align_shared_script_dependencies($scripts)
	{
		$needs_qtip = false;
		foreach ($scripts as $group) {
			if (is_array($group) && isset($group['simcal-qtip'])) {
				$needs_qtip = true;
				break;
			}
		}

		if (!$needs_qtip) {
			return $scripts;
		}

		foreach ($scripts as $index => $group) {
			if (!is_array($group) || empty($group['simcal-default-calendar']['deps'])) {
				continue;
			}
			$deps = $group['simcal-default-calendar']['deps'];
			if (!in_array('simcal-qtip', $deps, true)) {
				$deps[] = 'simcal-qtip';
				$scripts[$index]['simcal-default-calendar']['deps'] = $deps;
			}
		}

		return $scripts;
	}

	/**
	 * Localize each shared script handle once.
	 *
	 * @param array $scripts
	 * @return array
	 */
	private function dedupe_script_localization($scripts)
	{
		$seen = [];

		foreach ($scripts as $index => $group) {
			if (!is_array($group)) {
				continue;
			}
			foreach ($group as $handle => $script) {
				if (!is_array($script) || empty($script['localize'])) {
					continue;
				}
				if (isset($seen[$handle])) {
					unset($scripts[$index][$handle]['localize']);
				} else {
					$seen[$handle] = true;
				}
			}
		}

		return $scripts;
	}
}
