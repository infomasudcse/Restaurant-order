<?php
defined('ABSPATH') || exit;


if(!class_exists('Menu_CPT')) {
	class Menu_CPT
	{
		const POST_TYPE = 'restaurant_menu';

		public static function rst_register_menu_cpt() {
			$label = 'Menu';
			$label_plural = $label . 's';

			$labels = [
				'name'					=> _x($label, 'tca'),
				'singular_name'			=> _x($label, 'tca'),
				'add_new'				=> _x('Add New '.$label, 'tca'),
				'add_new_item'			=> _x('Add New '.$label, 'tca'),
				'edit_item'				=> _x('Edit '.$label, 'tca'),
				'all_items'				=> _x($label, 'tca'),
				'menu_name'				=> _x('Menu', 'tca'),
			];

			$args = [
				'labels'		=> $labels,
				'supports'		=> ['title', 'editor','excerpt'],
				'public'		=> true,
				'show_ui'		=> true,
				'show_in_rest'  => true,
				'has_archive'   => true,
				'rewrite' => array(
					'slug' => 'restaurant_menu'
				),
				'show_in_menu' => Restaurant_Plugin::MENU_SLUG
			];

			register_post_type(self::POST_TYPE, $args);

		}

		public static function get_all($exclude=[], $extra_args=[])
		{
			$args = [
				'posts_per_page' => -1,
				'post_type'   => self::POST_TYPE,
				'order'   => 'ASC',
				'exclude' => $exclude
			];

			if ($extra_args) {
				$args = array_merge($args, $extra_args);
			}

			$posts = get_posts($args);

			return $posts;
		}
	}
}

add_action('init', 'Menu_CPT::rst_register_menu_cpt');
