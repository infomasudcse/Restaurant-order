<?php
defined('ABSPATH') || exit;

function rst_register_order_table_tax() {
    register_taxonomy('order_table', 'restaurant_order', [
        'labels' => [
            'name'          => 'Order Table',
            'singular_name' => 'Order Table',
            'menu_name'     => 'Order Tables',
        ],
        'public'            => true,
        'show_ui'           => true,
        'show_in_rest'          => true, // add to REST API
		'hierarchical'          => false,

    ]);
}
add_action('init', 'rst_register_order_table_tax');
