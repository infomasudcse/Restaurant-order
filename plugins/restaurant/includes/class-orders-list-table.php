<?php

if ( ! class_exists('WP_List_Table') ) {
    require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

class Orders_List_Table extends WP_List_Table {

    private $data = [];

    public function __construct() {
        parent::__construct([
            'singular' => 'Order',
            'plural'   => 'Orders',
            'ajax'     => false
        ]);

        global $wpdb;
        $this->data = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}orders ORDER BY order_id DESC", ARRAY_A);
    }

    public function get_columns() {
        return [
            'order_id'      => 'ID',
            'customer_id'   => 'Customer',
            'table_id'      => 'Table',
            'subtotal'      => 'Subtotal',
            'total'         => 'Total',
            'status'        => 'Status',
            'payment_status'=> 'Paid',
            'created_at'    => 'Created'
        ];
    }

    public function prepare_items() {
        $columns  = $this->get_columns();
        $hidden   = [];
        $sortable = [];
        $this->_column_headers = [$columns, $hidden, $sortable];
        $this->items = $this->data;
    }

    public function column_default($item, $column_name) {
        return $item[$column_name] ?? '';
    }
}
