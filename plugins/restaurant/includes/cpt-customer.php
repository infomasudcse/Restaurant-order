<?php
defined('ABSPATH') || exit;
if(!class_exists('Customer_CPT')) {
	class Customer_CPT
	{
		const POST_TYPE = 'rst_customer';

		public static function rst_register_customer_cpt() {
			$label = 'Customer';
			$label_plural = $label . 's';

			$labels = [
				'name'					=> _x($label, 'tca'),
				'singular_name'			=> _x($label, 'tca'),
				'add_new'				=> _x('Add New '.$label, 'tca'),
				'add_new_item'			=> _x('Add New '.$label, 'tca'),
				'edit_item'				=> _x('Edit '.$label, 'tca'),
				'all_items'			=> _x($label, 'tca'),
				'menu_name'				=> _x($label, 'tca'),
			];

			$args = [
				'labels'		=> $labels,
				'supports'		=> ['title'],
				'public'		=> true,
				'show_ui'		=> true,
				'show_in_rest'      => true,
				'has_archive'       => true,
				'rewrite'           => ['slug' => 'rst_customer'],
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

		public static function save_customer($info)
		{
			global $wpdb;
			$return = 0;
			$name = $info['name'] ? : '';
			$phone = $info['phone'] ? : '';
			if ($name && $phone) {
				$new_post = [
					'post_title' => $name.'-'.$phone,
					'post_content' => '',
					'post_type' => self::POST_TYPE,
					'post_status' => 'publish'
				];
				$post_id = wp_insert_post($new_post, true);
				if (!is_wp_error($post_id)) {
					$customer = [
						'post_id'=> $post_id,
						'name'=> $name,
						'phone'=> $phone,
						'email'=> $info['email']?:'',
						'postcode'=> $info['postcode']?:'',
						'address' => $info['address']?:'',
					];
					$wpdb->insert( $wpdb->prefix.'customers', $customer, ['%d', '%s', '%s', '%s', '%s', '%s']);
				}
				$return =  $post_id;
			}

			return $return;
		}

		public static function update_database()
		{
			global $wpdb;
			require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
			$charset_collate = $wpdb->get_charset_collate();

			$sql = 'CREATE TABLE `' . $wpdb->prefix . 'customers` (
					`customer_id` bigint(20) unsigned auto_increment not null,
					`post_id` bigint(20) unsigned not null,
					`name` varchar(40) not null,
					`phone` varchar(20) not null,
					`email` varchar(40) not null,
					`postcode` varchar(10) not null,
					`address` varchar(100) not null,
					`created_at` timestamp not null default CURRENT_TIMESTAMP,
					PRIMARY KEY (`customer_id`)
				) ' . $charset_collate . ';
			';
			dbDelta($sql);
		}

	}

}

add_action('init', 'Customer_CPT::rst_register_customer_cpt');
