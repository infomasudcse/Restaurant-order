<?php
/*
Plugin Name: TCA Restaurant Menu
Plugin URI: http://www.thecoveyagency.com/
Description: Manage Restaurant Menu
Version: 1.0.0
Author: Md Masud, The Covey Agency
Author URI: http://www.thecoveyagency.com/
License: Private, for use by The Covey Agency Only
Copyright: The Covey Agency
Text Domain: tca
Domain Path: /lang
*/

if(!class_exists('TCA_Restaurant_Menu')) {

	class TCA_Restaurant_Menu
	{
		const POST_TYPE = 'restaurant_menu';


		public static function install()
		{
			self::init();

			flush_rewrite_rules();
		}

		public static function init()
		{
			self::register_cpt();
			
		}

		public static function get_field_values($field)
		{
			$args = [
				'posts_per_page' => -1,
				'post_type' => self::POST_TYPE,
				'post_status'		=> ['publish'],
				'meta_key' => $field,
				'meta_compare' => 'EXISTS'
			];

			$query = new WP_Query($args);

			$field_values = [];

			while ($query->have_posts()): $query->the_post();
				$field_values[] = get_field($field);
			endwhile;

			wp_reset_query();

			return $field_values;
		}

		public static function get_all($custom_args = [])
		{
			$args = [
				'posts_per_page'	=> -1,
				'post_type'			=> self::POST_TYPE,
				'post_status'		=> ['publish'],
				'order'				=> 'ASC',
				'orderby'			=> 'name'
			];

			$args = array_merge($args, $custom_args);

			$posts = get_posts($args);

			return $posts;
		}

		public static function get_by_name($name)
		{
			$args = [
				'name'			=> $name,
				'post_type'		=> self::POST_TYPE,
				'post_status'	=> ['publish'],
				'numberposts'	=> 1
			];
			if ($post = get_posts($args)) {
				return $post[0];
			}

			return false;
		}

		public static function get_by_id($id)
		{
			$args = [
				'include'		=> [$id],
				'post_type'		=> self::POST_TYPE,
				'post_status'	=> ['publish'],
				'numberposts'	=> 1
			];
			if ($post = get_posts($args)) {
				return $post[0];
			}

			return false;
		}

		private static function register_cpt()
		{
			$label = 'Restaurant Menu';
			$label_plural = $label . 's';

			$labels = [
				'name'					=> _x($label, 'tca'),
				'singular_name'			=> _x($label, 'tca'),
				'add_new'				=> _x('Add New '.$label, 'tca'),
				'add_new_item'			=> _x('Add New '.$label, 'tca'),
				'edit_item'				=> _x('Edit '.$label, 'tca'),
				'new_item'				=> _x('New '.$label, 'tca'),
				'view_item'				=> _x('View '.$label, 'tca'),
				'search_items'			=> _x('Search '.$label_plural, 'tca'),
				'not_found'				=> _x('No '.$label_plural.' found', 'tca'),
				'not_found_in_trash'	=> _x('No '.$label_plural.' found in Trash', 'tca'),
				'parent_item_colon'		=> _x('Parent '.$label.':', 'tca'),
				'menu_name'				=> _x($label_plural, 'tca'),
			];

			$args = [
				'labels'		=> $labels,
				'hierarchical'	=> true,
				'supports'		=> ['title', 'editor', 'page-attributes', 'thumbnail'],
				'public'		=> true,
				'show_ui'		=> true,
				'show_in_menu'	=> true,
				'menu_position' => 20,
				'menu_icon'		=> 'dashicons-food',
				'rewrite' => array(
					'slug' => self::POST_TYPE,
					'with_front' => true
				),
				'can_export'	=> true,
				'map_meta_cap'	=> true,
				'taxonomies' => array( 'category' ),                
			];

			register_post_type(self::POST_TYPE, $args);
		}
	}
}

add_action('init', 'TCA_Restaurant_Menu::init');
register_activation_hook(__FILE__, ['TCA_Restaurant_Menu', 'install']);