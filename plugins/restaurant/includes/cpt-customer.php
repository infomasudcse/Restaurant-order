<?php
defined('ABSPATH') || exit;

function rst_register_customer_cpt() {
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

	register_post_type('rst_customer', $args);

}
add_action('init', 'rst_register_customer_cpt');
