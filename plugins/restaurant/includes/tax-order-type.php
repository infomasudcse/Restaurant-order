<?php
defined('ABSPATH') || exit;

function rst_register_order_type_tax() {
    register_taxonomy('order_type', 'restaurant_order', [
        'labels' => [
            'name'          => 'Order Types',
            'singular_name' => 'Order Type',
            'menu_name'     => 'Order Types',
        ],
        'public'            => true,
        'show_ui'           => true,
        'show_in_rest'          => true, // add to REST API
		'hierarchical'          => false,
    ]);
}
add_action('init', 'rst_register_order_type_tax');
