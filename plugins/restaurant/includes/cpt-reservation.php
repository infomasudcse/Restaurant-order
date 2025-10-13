<?php
defined('ABSPATH') || exit;

if(!class_exists('Reservation_CPT')) {
	class Reservation_CPT
	{
		const POST_TYPE = 'rst_reservation';

		public static function admin_init()
		{
			add_action('acf/save_post', [static::class, 'after_acf_updated'],  30, 1);
			add_filter('manage_rst_reservation_posts_columns', [static::class, 'add_custom_column'], 10, 2 );
      		add_action('manage_rst_reservation_posts_custom_column', [static::class, 'post_status_column_in_post_table'], 10, 2 );
      		add_filter('manage_rst_reservation_posts_columns', [static::class, 'column_order'], 10, 2 );
		}

		public static function column_order($columns)
		{
			$n_columns = array();
			$move1 = 'reservation_status'; // what to move
			$move2 = 'action';
			$before = 'date'; // move before this
			foreach ($columns as $key => $value) {
				if ($key==$before) {
					$n_columns[$move1] = $move1;
					$n_columns[$move2] = $move2;
				}

				$n_columns[$key] = $value;
			}

			return $n_columns;
		}

		public static function post_status_column_in_post_table($column, $post_id)
		{
			$post_fields =  get_fields($post_id);
      		$status =  get_post_meta( $post_id, 'status', true);

			switch ($column) {
				case 'reservation_status':
					echo '<a href="'.get_edit_post_link($post_id).'" class="'.$status.'" ><b>'.$status.'</b></a>';
					break;
       			case 'action':
					echo '<select id="reservation_status_'.$post_id.'"><option value="requested" '.(($status == 'requested')? 'selected': '').'>Requested</option><option value="confirmed" '.(($status == 'confirmed')? 'selected': '').'>Confirmed</option><option value="cancelled" '.(($status == 'cancelled')? 'selected': '').'>Cancelled</option></select> <button data-reserv-id="'.$post_id.'" class="change-reservation-status button button-large button-secondary">Change</button> ';
					break;
			}
    	}

		public static function add_custom_column($columns)
		{
			return array_merge($columns, ['reservation_status'=> __('Reservation Status', 'rst_reservation'),'action'=> __('Action', 'rst_reservation')]);
		}

		public static function after_acf_updated($post_id)
		{
			$post = get_post($post_id);
			//validate post
			if ($post->post_type === self::POST_TYPE){
				$fields = get_fields($post_id);
				//update post title with name
				if ($fields['full_name'] != '' && $fields['phone'] != '') {
					wp_update_post(['ID'=> $post_id, 'post_title'=> $fields['full_name'].' - '.$fields['phone']]);
				}
			}
		}

		public static function rst_register_reservation_cpt() {
			$label = 'Reservation';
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
				'public'		=> false,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
				'show_ui'		=> true,
				'has_archive'         => false,
				'rewrite'             => false,
				'query_var'           => false,
				'show_in_rest'        => false,
				'show_in_admin_bar'   => false,
				'show_in_nav_menus'   => false,
				'show_in_menu' => Restaurant_Plugin::MENU_SLUG
			];

			register_post_type(self::POST_TYPE, $args);

		}

		public static function save_reservation($data){

			$new_post = [
				'post_title' => $data['name'].'-'.$data['phone'],
				'post_content' => '',
				'post_type' => self::POST_TYPE,
				'post_status' => 'publish'
			];

			$post_id = wp_insert_post($new_post, true);

			if(!is_wp_error($post_id)){
				update_post_meta($post_id, 'message', $data['message']);
				update_post_meta($post_id, 'full_name', $data['name']);
				update_post_meta($post_id, 'number_of_guests', $data['person']);
				update_post_meta($post_id, 'time', $data['reservation_for']);
				update_post_meta($post_id, 'date', $data['reservation_date']);
				update_post_meta($post_id, 'email', $data['email']);
				update_post_meta($post_id, 'phone', $data['phone']);
				update_post_meta($post_id, 'status', 'requested');

				return $post_id;
			} else {
				return false;
			}
		}

		public static function change_reservation($filters)
		{
			if ($reservation_post = get_post($filters['post_id'])) {

				update_post_meta($reservation_post->ID, 'status', $filters['status']);
			}

			return true;
		}

		public static function admin_ajax_entry()
		{
			$success = false;
			$data = [];

			switch ($_REQUEST['post_action']) {
				case 'get_reservations':
					$data = self::get_reservations($_GET['start'], $_GET['end']);
					$success = true;
					break;
				case 'change_reservation':
					$data = self::change_reservation($_POST['filters']);
					$success = true;
					break;

				case 'save_reservation':
					$data = self::save_reservation($_POST['data']);
					$success = true;
					break;

				default:
					break;
			}

			echo json_encode(['success' => $success, 'data' => $data]);
			wp_die();
		}
	}
}

add_action('init', 'Reservation_CPT::rst_register_reservation_cpt');
add_action('admin_init', 'Reservation_CPT::admin_init');
add_action('wp_ajax_reservation_cpt', 'Reservation_CPT::admin_ajax_entry');
add_action('wp_ajax_nopriv_reservation_cpt', 'Reservation_CPT::admin_ajax_entry');
