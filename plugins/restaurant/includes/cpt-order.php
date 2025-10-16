<?php
defined('ABSPATH') || exit;

if(!class_exists('TCA_Restaurant_Orders')) {

	class TCA_Restaurant_Orders
	{
		const POST_TYPE = 'restaurant_order';
		const SITINORDERTYPEID = '36';

		public static function init()
		{
			//add_action('admin_menu', [ static::class, 'register_order_menu' ], 9);
			add_action('admin_menu', [static::class, 'remove_default_taxonomy_metaboxes']);
			self::register();
		}

		public static function remove_default_taxonomy_metaboxes() {
			remove_meta_box('tagsdiv-order_type', 'restaurant_order', 'side');
			remove_meta_box('tagsdiv-order_table', 'restaurant_order', 'side');
		}

		public static function register_order_menu()
		{
			// add_submenu_page(
            //    	Restaurant_Plugin::MENU_SLUG,
            //     'Orders',
			// 	'Orders',
            //     'edit_posts',
            //     self::POST_TYPE,
            //     [ static::class, 'render_orders_page' ]
            // );
		}

		// public static function render_orders_page()
		// {
		// 	echo '<div class="wrap"><h1>Orders</h1>';

		// 	$orders_table = new Orders_List_Table();
		// 	$orders_table->prepare_items();
		// 	$orders_table->display();

		// 	echo '</div>';
		// }

		public static function register() {
			$label = 'Order';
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
				'has_archive'         => false,
				'rewrite'             => false,
				'query_var'           => false,
				'show_in_rest'        => false,
				'show_in_admin_bar'   => false,
				'show_in_nav_menus'   => false,
				'show_ui'		=> true,
				'show_in_rest'      => true,
				'show_in_menu' => Restaurant_Plugin::MENU_SLUG
			];

			register_post_type(self::POST_TYPE, $args);

		}

		public static function public_ajax_entry()
		{
			$success = false;
			$data = [];
			echo json_encode(['success' => $success, 'data' => $data]);
			wp_die();
		}


		public static function admin_ajax_entry()
		{
			$success = false;
			$data = [];
			switch ($_REQUEST['post_action']) {

				case 'save_order':
					$data = self::save_order($_POST['data'], $_POST['filters']);
					$success = true;
					break;

				case 'get_orders':
					$data = self::get_orders($_POST['data'], $_POST['filters']);
					$success = true;
					break;

				case 'update_order':
					$data = self::update_order($_POST['data'], $_POST['filters']);
					$success = true;
					break;

				case 'get_report':
					$data = self::get_report($_GET['start'], $_GET['end']);
					$success = true;
					break;

				case 'get_table':
					$data = self::get_table();
					$success = true;
					break;

				case 'get_table_order':
					$data = self::get_table_order($_POST['data'], $_POST['filters']);
					$success = true;
					break;

				case 'save_reservation':
					$data = self::save_reservation($_POST['data']);
					$success = true;
					break;

				case 'get_reservations':
					$data = self::get_reservations($_GET['start'], $_GET['end']);
					$success = true;
					break;
				case 'change_reservation':
					$data = self::change_reservation($_POST['data'], $_POST['filters']);
					$success = true;
					break;
				default:
					break;
			}

			echo json_encode(['success' => $success, 'data' => $data]);
			wp_die();
		}

		public static function change_reservation($data, $filters)
		{
			global $wpdb;
			$reservation_id = $data['id'];
			$status = $data['status'];
			$where = ['reservation_id' => $reservation_id ];
			$data = ['status'=>  $status ];
			$update = $wpdb->update('wp_reservation', $data, $where);

			return $update;
		}

		public static function get_reservations($start='', $end=''){
			global $wpdb;
			$vars = self::get_vars();
			if($start != '' && $end != ''){
				$vars = [$start, $end];
			}
			$data = [];
			$sql = 'SELECT * FROM '.$wpdb->prefix.'reservation
					WHERE date(reservation_date) >= %s AND date(reservation_date) < %s';

			$data_object = $wpdb->get_results( $wpdb->prepare($sql, $vars) );

			foreach($data_object as $reservation){
				$status = ['0'=>'Not Confirmed', '1'=> 'Confirmed', '2' => 'Cancelled' ];
				$status_html = '';
				foreach($status as $key=>$val){
					if($reservation->status == $key){
						$status_html .= '<option value="'.$key.'" selected>'.$val.'</option>';
					}else{
						$status_html .= '<option value="'.$key.'">'.$val.'</option>';
					}
				}

				$data[] = [
					date('d-m-Y', strtotime($reservation->reservation_date)),
					$reservation->reservation_for,
					$reservation->person,
					'<p>'.$reservation->name.'<br>'.$reservation->email.'<br>'.$reservation->phone.'</p>',
					$reservation->message,
					'<select id="" class="form-control change-reservation-status status'.$reservation->status.'" data-id="'.$reservation->reservation_id.'">'.$status_html.'</select>'

				];
			}
			return $data;

		}

		public static function save_reservation($data){
			global $wpdb;
			$wpdb->insert( $wpdb->prefix.'reservation', $data, ['%s', '%s', '%s', '%d', '%s', '%s', '%s'] );

			return $wpdb->insert_id;
		}

		public static function get_table_order($data, $filters){

			$orders = [];
			global $wpdb;
			$vars = array_merge( self::get_vars() , [$filters['table_id']]);
			$sql = "SELECT wpoi.*, wpo.type, wpo.instruction, wpp.post_title, wpt.name as category_name FROM `wp_orders` as wpo
			JOIN wp_order_items as wpoi on wpo.order_id = wpoi.order_id
			JOIN wp_posts as wpp on wpp.ID = wpoi.item_post_id
			JOIN wp_terms as wpt on wpt.term_id = wpoi.category_id
			WHERE wpo.created_at > %s AND wpo.created_at < %s AND wpo.table_id = %s AND wpo.payment_method = 0 AND wpo.payment_status = 0 ORDER BY wpo.created_at";
			$data_result = $wpdb->get_results( $wpdb->prepare($sql, $vars) );
			if($data_result){
				foreach($data_result as $item){
					$orders[] = $item;
				}
			}

			return $orders;
		}

		public static function get_table()
		{
			$tables = get_terms(['taxonomy'=> 'order_table', 'hide_empty' => false, 'order'=> 'DESC']);
			$order_table = self::get_tables_order();
			$html = '';
			if($tables){
				foreach($tables as $table){
					$busy_class = '';
					$busy = 0;
					if($order_table){
						if(in_array($table->term_id, $order_table)){
							$busy_class = 'busy';
							$busy = 1;
							}
						}
					$info = get_fields('term_'.$table->term_id)['table_description'];
					$html .= '<div class="rtable '.$busy_class.'" data-tablebusy="'.$busy.'" data-tablename="'.$table->name.'" data-tableid="'.$table->term_id.'"><span>'.$info['capacity'].' </span><span>'.$table->name.'</span></div>';
				}
			}

			return $html;
		}

		public static function get_tables_order(){
			$return = false;
			global $wpdb;
			$vars = self::get_vars();
			$vars[] = self::SITINORDERTYPEID;
			$sql = "SELECT wpo.table_id FROM `wp_orders` as wpo
			WHERE wpo.created_at > %s AND wpo.created_at < %s AND wpo.table_id > 0 AND wpo.payment_method = 0 AND wpo.payment_status = 0 AND wpo.type = %d ORDER BY wpo.created_at";
			$data_result = $wpdb->get_results( $wpdb->prepare($sql, $vars) );
			$tables = [];
			if($data_result){
				foreach($data_result as $result){
					$tables[] =  $result->table_id;
				}
				$return = $tables;
			}

			return $return;
		}

		public static function get_report($start='', $end=''){
			global $wpdb;
			$vars = self::get_vars();
			if($start != '' && $end != ''){
				$vars = [$start, $end];
			}
			$data = [];
			$sql = 'SELECT * FROM '.$wpdb->prefix.'orders
					WHERE created_at > %s AND date(created_at) <= %s';

			$data_object = $wpdb->get_results( $wpdb->prepare($sql, $vars) );

			foreach($data_object as $order){

				$data[] = [
					date('d-m-Y h:i', strtotime($order->created_at)),
					self::MONEY_SIGN.number_format($order->discount, 2, '.', ''),
					self::MONEY_SIGN.number_format($order->total, 2, '.', ''),
					self::get_payment_type($order->payment_method),
					ucwords(wp_get_current_user()->display_name),
					'<span class="delete-order text-muted" data-orderid="" data-ordertotal="">Edit</span> <span class="delete-order text-muted" data-orderid="" data-ordertotal="">Delete</span>'

				];
			}
			return $data;

		}

		public static function update_order($post_data, $filters){
			global $wpdb;
			/*$sql = "SELECT made, qty, order_id FROM `wp_order_items`
			WHERE order_item_id = %s";
			$data_result = $wpdb->get_row( $wpdb->prepare($sql, [$post_data['olid']]) );
			*/
			$qty = intval($post_data['olqty']);
			$newMade = intval($post_data['olmade']) + 1;
			$where = ['order_item_id' => $post_data['olid'] ];
			$data = ['made'=>  $newMade ];
			$update = $wpdb->update('wp_order_items', $data, $where);

			if($newMade == $qty ){
			 	self::check_or_update_order($post_data['oid']);
			}

			return self::get_orders();

		}

		private static function check_or_update_order($order_id){
			global $wpdb;
			$update = '';
			$sql = 'SELECT `order_item_id` FROM `wp_order_items` WHERE `qty` != `made` AND `order_id` = %d';
			$result = $wpdb->get_results( $wpdb->prepare($sql, [$order_id]) );
			if(!$result){
				$update = $wpdb->update('wp_orders', ['status'=> 2], ['order_id' => $order_id ]);
			}
		}

		public static function get_orders($post_data=array(), $filters=array()){
			$orders = [];
			global $wpdb;
			$vars = self::get_vars();
			$sql = "SELECT
			wpoi.order_item_id,
			wpoi.item_post_id,
			wpoi.price,
			wpoi.qty,
			wpoi.category_id,
			wpoi.made,
			wpo.type as order_type,
			wpo.instruction,
			wpo.order_id,
			wpo.created_at,
			wpp.post_title FROM `wp_orders` as wpo
			JOIN wp_order_items as wpoi on wpo.order_id = wpoi.order_id
			JOIN wp_posts as wpp on wpp.ID = wpoi.item_post_id
			WHERE wpo.created_at > %s AND wpo.created_at < %s AND wpo.status = 1 ORDER BY wpo.created_at";
			$data_result = $wpdb->get_results( $wpdb->prepare($sql, $vars) );
			if($data_result){

				foreach($data_result as $item){
					//$type = get_post($item->type);
					//$item->type = $type->post_title;
					$orders[$item->order_id][] = $item;

				}

				return $orders;
			}
		}

		public static function get_vars()
		{
			$today_start_date = date('Y-m-d').' 00:00:00';
			$date_to =  date('Y-m-d', strtotime('tomorrow')).' 00:00:00';

			return [$today_start_date, $date_to];
		}

		public static function save_order($data, $filter){

			global $wpdb;
			$return = false;
			$staus = 1; //unfinished order update to 2 when nothing to cook
			$logged_user =  wp_get_current_user();
			$customer_id = Customer_CPT::save_customer($data['customer']);
			$order_id = $data['order-id'];
			$discunt = 0;
			$subtotal = 0;
			$total = 0;
			$payment_status = $filter['paid'];
			$payment_method =  $filter['payment_type'];

			foreach($data['cart'] as $item){
				$subtotal += floatval($item['price']) * intval($item['qty']);
			}
			$total = $subtotal - $discunt;


			if($order_id){
				//update
				$order = [

					'customer_id'=> $customer_id,
					'discount'=> $discunt,
					'subtotal'=> $subtotal,
					'total'=> $total,
					'status'=> 1,
					'payment_method'=> $payment_method,
					'payment_reference'=> '0',
					'payment_status'=> $payment_status,
					'instruction'=>$data['instruction']?trim($data['instruction']):'',
				];

				$wpdb->update( $wpdb->prefix.'orders', $order, ['order_id' => $order_id], ['%d', '%f', '%f', '%f', '%d','%s','%d','%d','%s'], [ '%d'] );
				$wpdb->delete($wpdb->prefix.'order_items', ['order_id' => $order_id]);

			}else{
					$table_id = $data['table']?:'0';
					$order_type = $data['type']?:'0';

					//insert
					$post_id = wp_insert_post([
						'post_type'   => self::POST_TYPE,
						'post_status' => 'publish',
						'post_title'  => 'Order #' . date('dmy-hi'),
					]);

					$order = [
						'order_post_id'=> $post_id,
						'customer_id'=> $customer_id,
						'table_id' => $table_id,
						'discount'=> $discunt,
						'subtotal'=> $subtotal,
						'total'=> $total,
						'status'=> 1,
						'payment_method'=> $payment_method,
						'payment_reference'=> '0',
						'sold_by'=> $logged_user->ID,
						'payment_status'=> $payment_status,
						'instruction'=>$data['instruction']?trim($data['instruction']):'',
						'type' => $order_type
					];

					$wpdb->insert( $wpdb->prefix.'orders', $order, ['%d', '%d', '%d','%f', '%f', '%f', '%d','%d','%s','%d','%s', '%d'] );
					$order_id = $wpdb->insert_id;
					wp_update_post(['ID' => $post_id, 'post_title' => 'Order #'.$order_id]);
					update_post_meta( $post_id, '_rst_order_id', $order_id );
					update_post_meta( $post_id, '_rst_customer_id', $customer_id );
					update_post_meta( $post_id, '_rst_table_id', $table_id );
					update_post_meta( $post_id, '_rst_order_type_id', $order_type );

			}

			if($order_id){
				foreach($data['cart'] as $item){

					$status = (intval($item['qty'])  == intval($item['made']))? 2 : 1;
					$order_item = [
						'order_id' => $order_id,
						'item_post_id' => $item['id'],
						'qty' => $item['qty'],
						'price' => $item['price'],
						'category_id' => $item['category'],
						'made' => $item['made']
					];


					$wpdb->insert( $wpdb->prefix.'order_items', $order_item, ['%d', '%d', '%d', '%f','%d'] );
				}

				if($status > 1){
					$wpdb->update($wpdb->prefix.'orders', ['status' => $status], ['order_id' => $order_id]);
				}

				$return = true;
			}

			return $return;
		}

		public static function update_database()
		{
			global $wpdb;
			require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
			$charset_collate = $wpdb->get_charset_collate();

			$sql = 'CREATE TABLE `' . $wpdb->prefix . 'order_items` (
					`order_item_id` bigint(20) unsigned auto_increment not null,
					`order_id` bigint(20) unsigned not null,
					`item_post_id` bigint(20) unsigned not null,
					`price` decimal(10,2) default 0,
					`qty` TINYINT not null default 1,
					`made` TINYINT not null default 0,
					`category_id` bigint(20) unsigned not null,
					`created_at` timestamp not null default CURRENT_TIMESTAMP,
					PRIMARY KEY (`order_item_id`, `item_post_id`, `order_id`)
				) ' . $charset_collate . ';
			';
			dbDelta($sql);

			$sql = 'CREATE TABLE `' . $wpdb->prefix . 'orders` (
					`order_id` bigint(20) unsigned auto_increment not null,
					`order_post_id` bigint(20) unsigned not null,
					`discount` decimal(10,2) not null default 0,
					`subtotal` decimal(10,2) not null default 0,
					`total` decimal(10,2) not null default 0,
					`status` tinyint(1) unsigned not null,
					`payment_method` tinyint(1) unsigned not null,
					`payment_reference` varchar(64) not null,
					`sold_by` bigint(20) unsigned not null,
					`payment_status` tinyint(1) not null COMMENT "0=unpaid,1=paid",
					`instruction` varchar(100) not null,
					`created_at` timestamp not null default CURRENT_TIMESTAMP,
					PRIMARY KEY (`order_id`, `customer_id`, `sold_by`, `table_id`)
				) ' . $charset_collate . ';
			';
			dbDelta($sql);
		}
    }
}

add_action('init', 'TCA_Restaurant_Orders::init');
add_action('wp_ajax_restaurant_order', 'TCA_Restaurant_Orders::admin_ajax_entry');
add_action('wp_ajax_nopriv_restaurant_order', 'TCA_Restaurant_Orders::public_ajax_entry');
