<?php
/*
Plugin Name: Restaurant
Description: Manage Your Restaurant
Version: 1.0.0
Author: Md Masud
License: Private
Text Domain: tca
Domain Path: /lang
*/

defined('ABSPATH') || exit;

if ( ! class_exists('Restaurant_Plugin') ) {

    class Restaurant_Plugin {
        const VERSION    = '1.0.0';
        const MENU_SLUG  = 'restaurant';
        const MONEY_SIGN = '£';

        public static function init() {
            self::includes();
            self::init_hooks();
        }

        private static function includes() {
            require_once __DIR__ . '/includes/cpt-reservation.php';
            require_once __DIR__ . '/includes/cpt-order.php';
            require_once __DIR__ . '/includes/cpt-customer.php';
            require_once __DIR__ . '/includes/cpt-menu.php';
            require_once __DIR__ . '/includes/tax-menu-category.php';
            require_once __DIR__ . '/includes/tax-order-type.php';
            require_once __DIR__ . '/includes/tax-order-table.php';
            require_once __DIR__ . '/includes/class-orders-list-table.php';

        }

        private static function init_hooks() {
            add_action('admin_menu', [ static::class, 'register_admin_menu' ], 9);
            add_action('admin_enqueue_scripts', [ static::class, 'enqueue_admin_assets' ]);
            add_action('admin_menu', [ static::class, 'register_taxonomy_submenus' ]);
           add_filter('submenu_file', [ static::class, 'highlight_tax_submenu' ], 100);
           add_filter('parent_file', [ static::class, 'highlight_parent_menu' ], 100);

            add_action( 'login_enqueue_scripts', [static::class, 'my_login_logo'] );
			add_filter( 'login_display_language_dropdown', '__return_false' );
			add_action( 'wp_login', [static::class, 'wp_sessions_regenerate_for_new_device'], 10, 2);
        }

        public static function wp_sessions_regenerate_for_new_device( $user_login, $user ) {
			$sessions = WP_Session_Tokens::get_instance( $user->ID );
			// Destroy all sessions
			$sessions->destroy_all();
			// Set a fresh login session for this device
			wp_set_auth_cookie( $user->ID, true ); // true = remember me
		}

		public static function my_login_logo() {
            ?>
			<style type="text/css">
				#login h1 a, .login h1 a {
					background-image: url(<?php echo get_stylesheet_directory_uri(); ?>/assets/images/logo.png);
				height:65px;
				width:170px;
				background-size: 170px 65px;
				background-repeat: no-repeat;
					padding-bottom: 30px;
				}
				body.login div#login form#loginform p.submit input#wp-submit {
					background: #fb5849;
					border:#fb5849;
				}
				body.login div#login form#loginform input {
					border:1px solid #fb5849;
				}
				body.login div#login form#loginform input:focus {
					box-shadow:none;
				}
			</style>
		    <?php
        }

        public static function register_admin_menu() {
            add_menu_page(
                'Restaurant',
                'Restaurant',
                'edit_posts',
                self::MENU_SLUG,
                [ static::class, 'render_dashboard' ],
                'dashicons-food',
                22
            );
        }

        public static function render_dashboard() {
            echo '<div class="wrap"><h1>Restaurant</h1><p>Welcome to the Restaurant dashboard.</p></div>';
        }

        public static function enqueue_admin_assets($hook_suffix) {
            wp_enqueue_style(
                'restaurant-admin-css',
                plugin_dir_url(__FILE__) . 'includes/css/admin.css',
                [],
                self::VERSION
            );

            wp_enqueue_script(
                'restaurant-admin-js',
                plugin_dir_url(__FILE__) . 'includes/js/admin.js',
                ['jquery'],
                self::VERSION,
                true
            );

            wp_localize_script('restaurant-admin-js', 'restaurant_ajax', [
                'ajax_url' => admin_url('admin-ajax.php')
            ]);
        }

        public static function register_taxonomy_submenus() {
            add_submenu_page(
                self::MENU_SLUG,
                'Menu Categories',
                'Menu Categories',
                'edit_posts',
                'edit-tags.php?taxonomy=menu_category&post_type=restaurant_menu'
            );
            add_submenu_page(
                self::MENU_SLUG,
                'Order Types',
                'Order Types',
                'edit_posts',
                'edit-tags.php?taxonomy=order_type&post_type=restaurant_order'
            );
            add_submenu_page(
                self::MENU_SLUG,
                'Tables',
                'Tables',
                'edit_posts',
                'edit-tags.php?taxonomy=order_table&post_type=restaurant_order'
            );
        }

        public static function highlight_tax_submenu($submenu_file) {
            global $current_screen;
            if ( ! $current_screen ) return $submenu_file;

            if ( in_array($current_screen->base, ['edit-tags', 'term', 'term-new'], true) ) {
                $tax = $current_screen->taxonomy ?? '';
                $map = [
                    'menu_category' => 'edit-tags.php?taxonomy=menu_category&post_type=restaurant_menu',
                    'order_type'    => 'edit-tags.php?taxonomy=order_type&post_type=restaurant_order',
                    'order_table'   => 'edit-tags.php?taxonomy=order_table&post_type=restaurant_order',
                ];

                if ( isset($map[$tax]) ) {
                    return $map[$tax];
                }
            }
            return $submenu_file;
        }

        public static function highlight_parent_menu($parent_file) {
            global $current_screen;
            if ( ! $current_screen ) return $parent_file;

            if ( in_array($current_screen->base, ['edit-tags', 'term', 'term-new'], true) ) {
                $map = [
                    'menu_category' => 'edit-tags.php?taxonomy=menu_category&post_type=restaurant_menu',
                    'order_type'    => 'edit-tags.php?taxonomy=order_type&post_type=restaurant_order',
                    'order_table'   => 'edit-tags.php?taxonomy=order_table&post_type=restaurant_order',
                ];

                $tax = $current_screen->taxonomy ?? '';
                if ( isset($map[$tax]) ) {
                    $parent_file = self::MENU_SLUG;
                    $GLOBALS['submenu_file'] = $map[$tax];
                }
            }
            return $parent_file;
        }

        public static function activate() {
            // Include CPTs/taxonomies temporarily to flush rewrite rules
            require_once __DIR__ . '/includes/cpt-reservation.php';
            require_once __DIR__ . '/includes/cpt-order.php';
            require_once __DIR__ . '/includes/cpt-customer.php';
            require_once __DIR__ . '/includes/cpt-menu.php';
            require_once __DIR__ . '/includes/tax-menu-category.php';
            require_once __DIR__ . '/includes/tax-order-type.php';
            require_once __DIR__ . '/includes/tax-order-table.php';

		    TCA_Restaurant_Orders::update_database();
            Customer_CPT::update_database();

            flush_rewrite_rules();
        }

        public static function deactivate() {
            flush_rewrite_rules();
        }
    }
}

// Register hooks
register_activation_hook(__FILE__, [ 'Restaurant_Plugin', 'activate' ]);
register_deactivation_hook(__FILE__, [ 'Restaurant_Plugin', 'deactivate' ]);
add_action('plugins_loaded', [ 'Restaurant_Plugin', 'init' ]);
