<?php
/*
Plugin Name: Restaurant Roles & Login Redirect
Description: Creates waiter and manager roles with custom login redirects and access control.
Version: 1.0
Author: Md Masud
*/

add_action('init', 'restaurant_create_custom_roles');
function restaurant_create_custom_roles() {
    // Add waiter role with basic subscriber capabilities
    if (!get_role('waiter')) {
        add_role('waiter', 'Waiter', [
            'read' => true,
        ]);
    }

    // Add manager role with editor capabilities
    if (!get_role('manager')) {
        $editor = get_role('editor');
        add_role('manager', 'Manager', $editor->capabilities);
    }
}

add_filter('login_redirect', 'restaurant_custom_login_redirect', 10, 3);
function restaurant_custom_login_redirect($redirect_to, $request, $user) {
    if (!is_wp_error($user)) {
        if (in_array('waiter', (array) $user->roles)) {
            return home_url('/order');
        }
        if (in_array('manager', (array) $user->roles)) {
            return home_url('/report');
        }
    }
    return $redirect_to;
}

add_action('admin_init', 'restaurant_block_waiter_admin_access');
function restaurant_block_waiter_admin_access() {
    if (current_user_can('waiter') && !defined('DOING_AJAX')) {
        wp_redirect(home_url('/order'));
        exit;
    }
}
