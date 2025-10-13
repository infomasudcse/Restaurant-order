<?php
defined('ABSPATH') || exit;

function rst_register_menu_category_tax() {
    register_taxonomy('menu_category', ['restaurant_menu'], [
        'labels' => [
            'name'          => 'Menu Categories',
            'singular_name' => 'Menu Category',
            'menu_name'     => 'Menu Categories',
        ],
        'public'            => true,
        'show_ui'           => true,
        'show_in_rest'      => true,
        'hierarchical'      => true,
        'rewrite'           => ['slug' => 'menu-category'],
        'show_admin_column' => true,
    ]);
}
add_action('init', 'rst_register_menu_category_tax');
