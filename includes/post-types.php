<?php
/**
 * Custom Post Types and Taxonomies
 *
 * @package SimpleCalendar
 */
namespace SimpleCalendar;

if (!defined('ABSPATH')) {
	exit();
}

/**
 * Custom Post Types and Taxonomies.
 *
 * Register and initialize custom post types and custom taxonomies.
 *
 * @since 3.0.0
 */
class Post_Types
{
	/**
	 * Hook in WordPress init to register custom content.
	 *
	 * @since 3.0.0
	 */
	public function __construct()
	{
		// Register custom taxonomies.
		add_action('init', [__CLASS__, 'register_taxonomies'], 5);
		// Register custom post types.
		add_action('init', [__CLASS__, 'register_post_types'], 5);
		// Flush rewrite rules once after the SC Event post type is introduced.
		// This can be removed in upcoming releases.
		add_action('init', [__CLASS__, 'maybe_flush_rewrite_rules'], 99);
		new Frontend\Sc_Event_Single();
		// Filter the calendar feed post content to display a calendar view.
		add_filter('the_content', [$this, 'filter_post_content'], 100);
		// Delete calendar transients and notices upon post deletion.
		add_action('before_delete_post', [$this, 'upon_deletion'], 10, 1);
		// Keep stored event templates as HTML when a calendar is saved in the block editor.
		add_filter('wp_insert_post_data', [__CLASS__, 'normalize_calendar_post_content'], 10, 2);
		// Calendar posts were not previously part of the REST API.
		add_filter('rest_pre_dispatch', [$this, 'restrict_calendar_rest_access'], 10, 3);
	}

	/**
	 * Register custom taxonomies.
	 *
	 * @since 3.0.0
	 */
	public static function register_taxonomies()
	{
		do_action('simcal_register_taxonomies');

		if (!taxonomy_exists('calendar_feed')) {
			// Feed Type.
			$labels = [
				'name' => __('Events Source Types', 'google-calendar-events'),
				'singular_name' => __('Events Source Type', 'google-calendar-events'),
				'menu_name' => __('Events Source Type', 'google-calendar-events'),
				'all_items' => __('All Events Source Types', 'google-calendar-events'),
				'parent_item' => __('Parent Events Source Type', 'google-calendar-events'),
				'parent_item_colon' => __('Parent Events Source Type:', 'google-calendar-events'),
				'new_item_name' => __('New Events Source Type', 'google-calendar-events'),
				'add_new_item' => __('Add New Events Source Type', 'google-calendar-events'),
				'edit_item' => __('Edit Events Source Type', 'google-calendar-events'),
				'update_item' => __('Update Events Source Type', 'google-calendar-events'),
				'view_item' => __('View Events Source Type', 'google-calendar-events'),
				'separate_items_with_commas' => __('Separate events source types with commas', 'google-calendar-events'),
				'add_or_remove_items' => __('Add or remove events source types', 'google-calendar-events'),
				'choose_from_most_used' => __('Choose from the most used', 'google-calendar-events'),
				'popular_items' => __('Popular events source types', 'google-calendar-events'),
				'search_items' => __('Search Events Source Types', 'google-calendar-events'),
				'not_found' => __('Not Found', 'google-calendar-events'),
			];

			$args = [
				'hierarchical' => true,
				'labels' => $labels,
				'public' => false,
				'show_admin_column' => false,
				'show_in_nav_menus' => false,
				'show_tagcloud' => false,
				'show_ui' => false,
			];
			register_taxonomy('calendar_feed', ['calendar'], $args);
		}

		if (!taxonomy_exists('calendar_type')) {
			// Calendar Type.
			$labels = [
				'name' => __('Calendar Types', 'google-calendar-events'),
				'singular_name' => __('Calendar Type', 'google-calendar-events'),
				'menu_name' => __('Calendar Type', 'google-calendar-events'),
				'all_items' => __('All Calendar Types', 'google-calendar-events'),
				'parent_item' => __('Parent Calendar Type', 'google-calendar-events'),
				'parent_item_colon' => __('Parent Calendar Type:', 'google-calendar-events'),
				'new_item_name' => __('New Calendar Type', 'google-calendar-events'),
				'add_new_item' => __('Add New Calendar Type', 'google-calendar-events'),
				'edit_item' => __('Edit Calendar Type', 'google-calendar-events'),
				'update_item' => __('Update Calendar Type', 'google-calendar-events'),
				'view_item' => __('View Calendar Type', 'google-calendar-events'),
				'separate_items_with_commas' => __('Separate calendar types with commas', 'google-calendar-events'),
				'add_or_remove_items' => __('Add or remove calendar types', 'google-calendar-events'),
				'choose_from_most_used' => __('Choose from the most used', 'google-calendar-events'),
				'popular_items' => __('Popular calendar types', 'google-calendar-events'),
				'search_items' => __('Search Calendar Types', 'google-calendar-events'),
				'not_found' => __('Not Found', 'google-calendar-events'),
			];

			$args = [
				'hierarchical' => true,
				'labels' => $labels,
				'public' => false,
				'show_admin_column' => false,
				'show_in_nav_menus' => false,
				'show_tagcloud' => false,
				'show_ui' => false,
			];
			register_taxonomy('calendar_type', ['calendar'], $args);
		}

		if (!taxonomy_exists('calendar_category')) {
			// Feed Category.
			$labels = [
				'name' => __('Categories', 'google-calendar-events'),
				'singular_name' => __('Category', 'google-calendar-events'),
				'menu_name' => __('Categories', 'google-calendar-events'),
				'all_items' => __('All Categories', 'google-calendar-events'),
				'parent_item' => __('Parent Category', 'google-calendar-events'),
				'parent_item_colon' => __('Parent Category:', 'google-calendar-events'),
				'new_item_name' => __('New Category', 'google-calendar-events'),
				'add_new_item' => __('Add New Category', 'google-calendar-events'),
				'edit_item' => __('Edit Category', 'google-calendar-events'),
				'update_item' => __('Update Category', 'google-calendar-events'),
				'view_item' => __('View Category', 'google-calendar-events'),
				'separate_items_with_commas' => __('Separate categories with commas', 'google-calendar-events'),
				'add_or_remove_items' => __('Add or remove categories', 'google-calendar-events'),
				'choose_from_most_used' => __('Choose from the most used', 'google-calendar-events'),
				'popular_items' => __('Popular Categories', 'google-calendar-events'),
				'search_items' => __('Search Categories', 'google-calendar-events'),
				'not_found' => __('Not Found', 'google-calendar-events'),
			];

			$args = [
				'hierarchical' => true,
				'labels' => $labels,
				'public' => true,
				'show_admin_column' => true,
				'show_in_nav_menus' => true,
				'show_tagcloud' => false,
				'show_ui' => true,
				'show_in_rest' => true,
			];

			register_taxonomy('calendar_category', ['calendar'], $args);
		}

		if (!taxonomy_exists('sc-event-category')) {
			$labels = [
				'name' => __('Event Categories', 'google-calendar-events'),
				'singular_name' => __('Event Category', 'google-calendar-events'),
				'menu_name' => __('Categories', 'google-calendar-events'),
				'all_items' => __('All Event Categories', 'google-calendar-events'),
				'parent_item' => __('Parent Event Category', 'google-calendar-events'),
				'parent_item_colon' => __('Parent Event Category:', 'google-calendar-events'),
				'new_item_name' => __('New Event Category Name', 'google-calendar-events'),
				'add_new_item' => __('Add New Event Category', 'google-calendar-events'),
				'edit_item' => __('Edit Event Category', 'google-calendar-events'),
				'update_item' => __('Update Event Category', 'google-calendar-events'),
				'view_item' => __('View Event Category', 'google-calendar-events'),
				'separate_items_with_commas' => __('Separate event categories with commas', 'google-calendar-events'),
				'add_or_remove_items' => __('Add or remove event categories', 'google-calendar-events'),
				'choose_from_most_used' => __('Choose from the most used event categories', 'google-calendar-events'),
				'popular_items' => __('Popular Event Categories', 'google-calendar-events'),
				'search_items' => __('Search Event Categories', 'google-calendar-events'),
				'not_found' => __('No event categories found', 'google-calendar-events'),
				'back_to_items' => __('Back to Event Categories', 'google-calendar-events'),
			];

			$args = [
				'hierarchical' => true,
				'labels' => $labels,
				'public' => true,
				'publicly_queryable' => true,
				'show_admin_column' => true,
				'show_in_nav_menus' => true,
				'show_in_rest' => false,
				'show_tagcloud' => false,
				'show_ui' => true,
				'show_in_menu' => true,
				'rewrite' => [
					'slug' => 'sc-event-category',
					'with_front' => false,
					'hierarchical' => true,
				],
			];

			register_taxonomy(
				'sc-event-category',
				['sc-event'],
				apply_filters('simcal_sc_event_category_taxonomy_args', $args),
			);
		}

		if (!taxonomy_exists('sc-event-tag')) {
			$labels = [
				'name' => __('Event Tags', 'google-calendar-events'),
				'singular_name' => __('Event Tag', 'google-calendar-events'),
				'menu_name' => __('Tags', 'google-calendar-events'),
				'all_items' => __('All Event Tags', 'google-calendar-events'),
				'new_item_name' => __('New Event Tag Name', 'google-calendar-events'),
				'add_new_item' => __('Add New Event Tag', 'google-calendar-events'),
				'edit_item' => __('Edit Event Tag', 'google-calendar-events'),
				'update_item' => __('Update Event Tag', 'google-calendar-events'),
				'view_item' => __('View Event Tag', 'google-calendar-events'),
				'separate_items_with_commas' => __('Separate event tags with commas', 'google-calendar-events'),
				'add_or_remove_items' => __('Add or remove event tags', 'google-calendar-events'),
				'choose_from_most_used' => __('Choose from the most used event tags', 'google-calendar-events'),
				'popular_items' => __('Popular Event Tags', 'google-calendar-events'),
				'search_items' => __('Search Event Tags', 'google-calendar-events'),
				'not_found' => __('No event tags found', 'google-calendar-events'),
				'back_to_items' => __('Back to Event Tags', 'google-calendar-events'),
			];

			$args = [
				'hierarchical' => false,
				'labels' => $labels,
				'public' => true,
				'publicly_queryable' => true,
				'show_admin_column' => true,
				'show_in_nav_menus' => true,
				'show_in_rest' => false,
				'show_tagcloud' => true,
				'show_ui' => true,
				'show_in_menu' => true,
				'rewrite' => [
					'slug' => 'sc-event-tag',
					'with_front' => false,
				],
			];

			register_taxonomy('sc-event-tag', ['sc-event'], apply_filters('simcal_sc_event_tag_taxonomy_args', $args));
		}
	}

	/**
	 * Register custom post types.
	 *
	 * @since 3.0.0
	 */
	public static function register_post_types()
	{
		do_action('simcal_register_post_types');

		if (!post_type_exists('calendar')) {
			// Calendar feed post type.
			$labels = [
				'name' => _x('Calendars', 'Post Type General Name', 'google-calendar-events'),
				'singular_name' => _x('Calendar', 'Post Type Singular Name', 'google-calendar-events'),
				'menu_name' => __('Calendars', 'google-calendar-events'),
				'name_admin_bar' => __('Calendar', 'google-calendar-events'),
				'parent_item_colon' => __('Parent Calendar:', 'google-calendar-events'),
				'all_items' => __('All Calendars', 'google-calendar-events'),
				'add_new_item' => __('Add New calendar', 'google-calendar-events'),
				'add_new' => __('Add New', 'google-calendar-events'),
				'new_item' => __('New Calendar', 'google-calendar-events'),
				'edit_item' => __('Edit Calendar', 'google-calendar-events'),
				'update_item' => __('Update Calendar', 'google-calendar-events'),
				'view_item' => __('View Calendar', 'google-calendar-events'),
				'search_items' => __('Search Calendar', 'google-calendar-events'),
				'not_found' => __('Calendars not found', 'google-calendar-events'),
				'not_found_in_trash' => __('Calendars not found in Trash', 'google-calendar-events'),
			];

			$rewrite_rules = [
				'feeds' => false,
				'pages' => false,
				'with_front' => false,
				'slug' => 'calendar',
			];

			$svg_icon =
				'data:image/svg+xml;base64,PD94bWwgdmVyc2lvbj0iMS4wIiBlbmNvZGluZz0idXRmLTgiPz48IURPQ1RZUEUgc3ZnIFBVQkxJQyAiLS8vVzNDLy9EVEQgU1ZHIDEuMS8vRU4iICJodHRwOi8vd3d3LnczLm9yZy9HcmFwaGljcy9TVkcvMS4xL0RURC9zdmcxMS5kdGQiPjxzdmcgdmVyc2lvbj0iMS4xIiBpZD0iU2hhcGVzX3hBMF9JbWFnZV8xXyIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIiB4bWxuczp4bGluaz0iaHR0cDovL3d3dy53My5vcmcvMTk5OS94bGluayIgeD0iMHB4IiB5PSIwcHgiIHZpZXdCb3g9IjAgMCAxMDI0IDEwMjQiIGVuYWJsZS1iYWNrZ3JvdW5kPSJuZXcgMCAwIDEwMjQgMTAyNCIgeG1sOnNwYWNlPSJwcmVzZXJ2ZSI+PHBhdGggZmlsbD0ibm9uZSIgc3Ryb2tlPSIjMDAwMDAwIiBzdHJva2UtbWl0ZXJsaW1pdD0iMTAiIGQ9Ik01MTMuNCwxMDEzLjNjLTE2My44LDAtMzI3LjcsMC00OTEuNSwwYy05LjcsMC04LjgsMC45LTguOC04LjljMC0yNDMuNywwLjItNDg3LjMtMC4zLTczMWMtMC4xLTM5LjYsMjcuNy03Ni40LDY5LjYtODIuM2MzLTAuNCw2LTAuNSw5LTAuNWMzNSwwLDcwLDAuMSwxMDUtMC4xYzUuMSwwLDYuNSwxLjQsNi41LDYuNWMtMC4yLDI2LjgsMC4xLDUzLjctMC4yLDgwLjVjLTAuMiwxNS4yLDMuOSwyOC4yLDE1LjksMzguMmMyLjcsMi4yLDUsNC44LDcuNCw3LjRjOCw4LjYsMTguMSwxMi40LDI5LjYsMTIuNGMzMC43LDAuMiw2MS4zLDAuMiw5MiwwYzExLjItMC4xLDIxLjItMy45LDI5LjEtMTIuMmMzLjQtMy42LDctNy4yLDEwLjYtMTAuNmM5LTguNCwxMi43LTE4LjksMTIuNy0zMWMwLjEtMjguMiwwLTU2LjMsMC04NC41YzAtNi42LDAtNi42LDYuNi02LjZjNzEuNSwwLDE0MywwLDIxNC41LDBjNi42LDAsNi42LDAsNi42LDYuN2MwLDI2LjgsMC4yLDUzLjctMC4xLDgwLjVjLTAuMiwxNSw1LjEsMjYuOCwxNS40LDM4YzEzLjYsMTQuNywyOC45LDIwLjgsNDguNywyMC4xYzI1LjYtMSw1MS4zLTAuNCw3Ny0wLjJjMTMuOSwwLjEsMjQuOC01LjEsMzUuNC0xNC40YzE1LjktMTQsMjIuMS0zMC40LDIxLjEtNTEuM2MtMS4xLTI0LjMtMC4xLTQ4LjctMC40LTczYzAtNS4xLDEuNC02LjUsNi41LTYuNWMzNC43LDAuMiw2OS4zLDAsMTA0LDAuMWM0Mi4zLDAuMiw3OC4zLDM2LDc4LjMsNzguM2MwLjEsMjQ2LDAsNDkyLDAsNzM4YzAsNi40LDAsNi40LTcuMyw2LjRDODQyLDEwMTMuMyw2NzcuNywxMDEzLjMsNTEzLjQsMTAxMy4zeiBNNDM5LjUsNjc4LjljMS42LTEsMi4yLTEuNSwzLTEuOGMxMS44LTUuOCwyMS41LTE0LjIsMjktMjQuOGMyNC4zLTM0LjEsMjQuMy03MC45LDguNi0xMDcuOGMtMTMuMy0zMS4zLTM5LjMtNDkuMy03MS01OS40Yy0yNy42LTguOC01Ni05LjQtODQuNS01LjZjLTIwLjMsMi43LTM5LjIsOS42LTU1LjUsMjIuMmMtMzUuNSwyNy4yLTQ4LjQsNjUuMS01MC40LDEwOGMtMC4yLDMuNywyLjEsMy45LDQuOCwzLjljMjIuMiwwLDQ0LjMtMC4xLDY2LjUsMGMzLjgsMCw1LjQtMS4xLDUuMy01LjFjLTAuMS03LjcsMS0xNS4zLDMtMjIuN2M1LjQtMjAsMTYuNS0zNC43LDM3LjgtMzkuN2M4LjEtMS45LDE2LjMtMi4xLDI0LjQtMS4zYzIxLjQsMi4xLDM2LjMsMTMuMSw0My41LDMzLjdjMy41LDEwLjEsMy45LDIwLjQsMi45LDMxYy0yLjIsMjMuNC0xNi4yLDM5LjctMzkuMSw0NC42Yy0xMy4yLDIuOC0yNi42LDQuMS00MC4yLDRjLTMuNywwLTUsMS4yLTQuOSw0LjljMC4xLDE2LjUsMC4yLDMzLDAsNDkuNWMwLDQsMS41LDUuMiw1LjMsNS4xYzEyLjktMC4zLDI1LjYsMC45LDM4LjMsM2MyNi4zLDQuMiw0My41LDE4LjgsNDkuMiw0MmMzLjMsMTMuNSwzLDI3LjEtMC4yLDQwLjZjLTIuMyw5LjctNi44LDE4LjQtMTMuOCwyNS43Yy0xNS40LDE2LjEtMzQuNSwyMS42LTU2LDE4LjljLTI3LjUtMy40LTQzLjUtMTgtNTAuNS00NC44Yy0xLjktNy4zLTMuMS0xNC43LTIuOC0yMi4yYzAuMi00LTEuMS01LjYtNS40LTUuNmMtMjMuNywwLjItNDcuMywwLjItNzEsMGMtNCwwLTUuNCwxLjItNC45LDUuMmMxLjQsMTMuMiwyLjcsMjYuNSw1LjksMzkuNWMxMS4xLDQ1LjIsMzguMiw3NS42LDgzLjQsODguMmMzNi43LDEwLjMsNzMuOCwxMC4xLDExMC41LDAuMWMyNC41LTYuNiw0NC43LTIwLjEsNjEtMzkuOGMyNC41LTI5LjcsMzQuNC02My45LDMxLjQtMTAxLjljLTIuMi0yNy40LTEyLjUtNTEuMy0zMy42LTY5LjhDNDYwLjcsNjg5LjMsNDUxLjksNjgyLDQzOS41LDY3OC45eiBNNzU1LDY5Mi41YzAtNjguNi0wLjEtMTM3LjMsMC4xLTIwNS45YzAtNS4xLTEuNC02LjUtNi41LTYuNGMtMTguMywwLjMtMzYuNywwLjQtNTUsMGMtNS43LTAuMS03LjIsMS45LTguMiw3Yy01LjksMzIuMS0yNC40LDUzLTU2LjMsNjEuMWMtMTcuNSw0LjUtMzUuNiw1LTUzLjUsNS44Yy0zLjksMC4yLTUuMiwxLjQtNS4yLDUuM2MwLjIsMTUuMywwLjIsMzAuNywwLDQ2Yy0wLjEsNC4zLDEuNiw1LjQsNS42LDUuM2MxNC4yLTAuMiwyOC4zLTAuMSw0Mi41LTAuMWMxNS41LDAsMzEsMC4xLDQ2LjUtMC4xYzQuMSwwLDUuOSwxLjMsNS41LDUuNGMtMC4xLDEuNywwLDMuMywwLDVjMCw5Mi4xLDAsMTg0LjMsMCwyNzYuNGMwLDcuMiwwLDcuMiw3LDcuMmMyMy41LDAsNDcsMCw3MC41LDBjNywwLDcsMCw3LTcuMkM3NTUsODI5LjEsNzU1LDc2MC44LDc1NSw2OTIuNXoiLz48cGF0aCBmaWxsPSJub25lIiBzdHJva2U9IiMwMDAwMDAiIHN0cm9rZS1taXRlcmxpbWl0PSIxMCIgZD0iTTM3Ni43LDE5OS4yYzAsMjQuMiwwLDQ4LjMsMCw3Mi41Yy0wLjEsMjMuMS0xNy40LDQwLjUtNDAuNCw0MC42Yy0yMy4zLDAuMS00Ni42LDAuMS03MCwwYy0yMi44LTAuMS00MC4zLTE3LjQtNDAuMy00MC4xYy0wLjEtNDguNS0wLjEtOTYuOSwwLTE0NS40YzAtMjIuNCwxNy41LTQwLDM5LjktNDAuMWMyMy43LTAuMSw0Ny4zLTAuMSw3MSwwYzIyLjQsMC4xLDM5LjgsMTcuNywzOS44LDQwLjFDMzc2LjgsMTUwLjksMzc2LjcsMTc1LjEsMzc2LjcsMTk5LjJ6Ii8+PHBhdGggZmlsbD0ibm9uZSIgc3Ryb2tlPSIjMDAwMDAwIiBzdHJva2UtbWl0ZXJsaW1pdD0iMTAiIGQ9Ik04MDEuNywxOTkuNmMwLDI0LDAsNDgsMCw3MmMwLDIzLjQtMTcuMyw0MC43LTQwLjcsNDAuOGMtMjMuMiwwLjEtNDYuMywwLjEtNjkuNSwwYy0yMy4xLTAuMS00MC41LTE3LjQtNDAuNS00MC41Yy0wLjEtNDguMy0wLjEtOTYuNiwwLTE0NC45YzAtMjIuNywxNy41LTQwLjIsNDAuMi00MC4zYzIzLjMtMC4xLDQ2LjYtMC4xLDcwLDBjMjMuMSwwLjEsNDAuNCwxNy40LDQwLjUsNDAuNUM4MDEuOCwxNTEuMyw4MDEuNywxNzUuNCw4MDEuNywxOTkuNnoiLz48L3N2Zz4=';

			$args = [
				'capability_type' => 'post',
				'exclude_from_search' => false,
				'has_archive' => false,
				'hierarchical' => false,
				'label' => __('Calendar', 'google-calendar-events'),
				'labels' => $labels,
				'query_var' => true,
				'public' => true,
				'publicly_queryable' => true,
				'menu_icon' => $svg_icon,
				'menu_position' => 26.8,
				'rewrite' => $rewrite_rules,
				'show_in_admin_bar' => true,
				'show_in_menu' => true,
				'show_in_nav_menus' => true,
				'show_in_rest' => true,
				'show_ui' => true,
				'supports' => ['title', 'editor'],
				'taxonomies' => ['calendar_category', 'calendar_feed', 'calendar_type'],
			];

			register_post_type('calendar', apply_filters('simcal_post_type_registration_args', $args));
		}

		if (!post_type_exists('sc-event')) {
			$labels = [
				'name' => _x('Events', 'Post Type General Name', 'google-calendar-events'),
				'singular_name' => _x('Event', 'Post Type Singular Name', 'google-calendar-events'),
				'menu_name' => __('Events', 'google-calendar-events'),
				'name_admin_bar' => __('Event', 'google-calendar-events'),
				'parent_item_colon' => __('Parent Event:', 'google-calendar-events'),
				'all_items' => __('All Events', 'google-calendar-events'),
				'add_new_item' => __('Add New Event', 'google-calendar-events'),
				'add_new' => __('Add New Event', 'google-calendar-events'),
				'new_item' => __('New Event', 'google-calendar-events'),
				'edit_item' => __('Edit Event', 'google-calendar-events'),
				'update_item' => __('Update Event', 'google-calendar-events'),
				'view_item' => __('View Event', 'google-calendar-events'),
				'search_items' => __('Search Events', 'google-calendar-events'),
				'not_found' => __('No events found.', 'google-calendar-events'),
				'not_found_in_trash' => __('No events found in Trash.', 'google-calendar-events'),
			];

			$args = [
				'capability_type' => 'post',
				'exclude_from_search' => false,
				'has_archive' => false,
				'hierarchical' => false,
				'label' => __('Event', 'google-calendar-events'),
				'labels' => $labels,
				'query_var' => true,
				'public' => true,
				'publicly_queryable' => true,
				'rewrite' => [
					'slug' => 'sc-event',
					'with_front' => false,
					'feeds' => false,
					'pages' => false,
				],
				'menu_icon' => 'dashicons-calendar-alt',
				'menu_position' => 26.9,
				'show_in_admin_bar' => true,
				'show_in_menu' => true,
				'show_in_nav_menus' => true,
				'show_in_rest' => false,
				'show_ui' => true,
				'supports' => ['title', 'editor', 'thumbnail'],
				'taxonomies' => ['sc-event-category', 'sc-event-tag'],
			];

			if (!simcal_is_sc_event_post_type_enabled()) {
				// Keep the post type registered so existing events and their permalinks
				// keep working, but take it out of the admin UI entirely.
				$args['show_in_admin_bar'] = false;
				$args['show_in_menu'] = false;
				$args['show_in_nav_menus'] = false;
				$args['show_ui'] = false;
			}

			register_post_type('sc-event', apply_filters('simcal_sc_event_post_type_args', $args));
			register_taxonomy_for_object_type('sc-event-category', 'sc-event');
			register_taxonomy_for_object_type('sc-event-tag', 'sc-event');
		}
	}

	/**
	 * Flush rewrite rules once after registering the SC Event post type.
	 *
	 * @since 4.2.0
	 */
	public static function maybe_flush_rewrite_rules()
	{
		if ('2' === (string) get_option('simple-calendar_flush_rewrite_sc_event')) {
			return;
		}

		flush_rewrite_rules(false);
		update_option('simple-calendar_flush_rewrite_sc_event', '2');
	}

	/**
	 * Convert block editor markup in calendar content to HTML before saving.
	 *
	 * @since  4.5.0
	 *
	 * @param  array $data    Sanitized post data.
	 * @param  array $postarr Raw post data.
	 *
	 * @return array
	 */
	public static function normalize_calendar_post_content($data, $postarr)
	{
		if (empty($data['post_type']) || 'calendar' !== $data['post_type']) {
			return $data;
		}

		if (isset($data['post_content'])) {
			// wp_insert_post_data receives slashed data. Unslash before block
			// parsing so block attributes JSON is valid, then re-slash so the
			// caller's wp_unslash() does not strip intentional backslashes.
			$data['post_content'] = wp_slash(
				simcal_normalize_event_template(wp_unslash($data['post_content']))
			);
		}

		return $data;
	}

	/**
	 * Keep calendar REST routes available to logged-in editors only.
	 *
	 * The block editor loads calendar posts through REST. Public calendar pages
	 * stay on the normal frontend routes.
	 *
	 * @since  4.5.0
	 *
	 * @param  mixed            $result  Response to replace the requested version with.
	 * @param  \WP_REST_Server  $server  Server instance.
	 * @param  \WP_REST_Request $request Request used to generate the response.
	 *
	 * @return mixed
	 */
	public function restrict_calendar_rest_access($result, $server, $request)
	{
		$route = (string) $request->get_route();

		if (!preg_match('#^/wp/v2/(calendar|calendar_category)(/|$)#', $route)) {
			return $result;
		}

		if (is_user_logged_in() && current_user_can('edit_posts')) {
			return $result;
		}

		return new \WP_Error('rest_forbidden', __('Sorry, you are not allowed to do that.', 'google-calendar-events'), [
			'status' => rest_authorization_required_code(),
		]);
	}

	/**
	 * Filter post content to output a calendar.
	 *
	 * @since  3.0.0
	 *
	 * @param  string $the_content
	 *
	 * @return string
	 */
	public function filter_post_content($the_content)
	{
		if (is_singular()) {
			global $post;

			if ('calendar' == $post->post_type) {
				if (is_admin() && !defined('DOING_AJAX')) {
					return '';
				} else {
					ob_start();
					simcal_print_calendar($post);
					return ob_get_clean();
				}
			} else {
				$post_types = [];
				$settings = get_option('simple-calendar_settings_calendars');
				if (isset($settings['general']['attach_calendars_posts'])) {
					$post_types = $settings['general']['attach_calendars_posts'];
				}

				if (empty($post_types)) {
					return $the_content;
				}

				if (in_array($post->post_type, (array) $post_types)) {
					$id = absint(get_post_meta($post->ID, '_simcal_attach_calendar_id', true));

					if ($id > 0) {
						$pos = esc_attr(get_post_meta($post->ID, '_simcal_attach_calendar_position', true));

						ob_start();

						if ('after' == $pos) {
							// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- already-filtered post content; wp_kses_post would strip embeds.
							echo $the_content;
							simcal_print_calendar($id);
						} elseif ('before' == $pos) {
							simcal_print_calendar($id);
							// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- already-filtered post content; wp_kses_post would strip embeds.
							echo $the_content;
						} else {
							// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- already-filtered post content; wp_kses_post would strip embeds.
							echo $the_content;
						}

						return ob_get_clean();
					}
				}
			}
		}

		return $the_content;
	}

	/**
	 * Upon posts deletion.
	 *
	 * Delete transients and notices when a calendar is deleted.
	 *
	 * @since 3.0.0
	 *
	 * @param $post_id
	 */
	public function upon_deletion($post_id)
	{
		$post_type = get_post_type($post_id);

		if ('calendar' == $post_type) {
			$notices = get_option('simple-calendar_admin_notices', []);

			if (!empty($notices) && isset($notices['calendar_' . strval($post_id)])) {
				unset($notices['calendar_' . strval($post_id)]);
				update_option('simple-calendar_admin_notices', $notices);
			}

			simcal_delete_feed_transients($post_id);
		}
	}
}
